// MediPOS desktop launcher (MediPOS.exe).
//
// Starts the bundled PHP server for the Laravel app without XAMPP, opens it in
// an Edge/Chrome app window and stops everything when that window is closed.
//
//   MediPOS.exe          start (or open another window if already running)
//   MediPOS.exe --stop   stop the server, the scheduler and other launchers
//
// Built by tools\installer\build-installer.ps1 with the C# compiler that ships
// with Windows (.NET Framework 4), so it must stay C# 5: no $"", ?. or nameof.

using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Management;
using System.Net;
using System.Net.Sockets;
using System.Text;
using System.Text.RegularExpressions;
using System.Threading;
using System.Windows.Forms;

static class Launcher
{
    static string AppDir;
    static string PhpExe;
    static string LogFile;
    static string StateFile;

    [STAThread]
    static int Main(string[] args)
    {
        AppDir = AppDomain.CurrentDomain.BaseDirectory.TrimEnd('\\');
        PhpExe = Path.Combine(AppDir, @"php\php.exe");
        LogFile = Path.Combine(AppDir, @"storage\logs\launcher.log");
        StateFile = Path.Combine(AppDir, @"storage\framework\medipos-launcher.state");

        bool stop = false, prepare = false;
        foreach (string a in args)
        {
            string arg = a.TrimStart('-', '/').ToLowerInvariant();
            if (arg == "stop") stop = true;
            if (arg == "prepare") prepare = true;
        }

        try
        {
            if (stop)
            {
                Log("--stop requested");
                StopLaunchers();
                StopServer();
                return 0;
            }
            if (prepare)
            {
                // Run by the installer: does the slow first-start work (antivirus scans
                // of thousands of new files, database creation) while Setup is still open.
                Log("--prepare requested");
                Prepare();
                WarmUp();
                Log("--prepare done");
                return 0;
            }

            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            return Run();
        }
        catch (Exception ex)
        {
            Log("FATAL " + ex);
            if (!stop && !prepare) ShowError("MediPOS start nahi ho saka.\n\n" + ex.Message);
            return 1;
        }
    }

    // ------------------------------------------------------------------ start

    static int Run()
    {
        if (!File.Exists(PhpExe))
        {
            ShowError("PHP nahi mila: " + PhpExe + "\n\nMediPOS dobara install karein.");
            return 1;
        }

        bool owner;
        using (Mutex mutex = new Mutex(true, "Local\\MediPOS.Launcher." + PathHash(AppDir), out owner))
        {
            if (!owner)
            {
                // Another MediPOS.exe already runs the server: just open one more window.
                string url = WaitForRunningUrl(StartTimeoutSeconds + 60);
                if (url == null)
                {
                    ShowError("MediPOS pehle se start ho raha hai, thori dair baad dobara kholen.");
                    return 1;
                }
                OpenBrowser(url);
                return 0;
            }

            string appUrl = null;
            Exception failure = null;
            Splash splash = new Splash();
            splash.Shown += delegate
            {
                Thread worker = new Thread(delegate ()
                {
                    try { appUrl = StartServer(); }
                    catch (Exception ex) { failure = ex; }
                    finally { try { splash.BeginInvoke(new MethodInvoker(splash.Close)); } catch { } }
                });
                worker.IsBackground = true;
                worker.Start();
            };
            Application.Run(splash);

            if (failure != null)
            {
                Log("Start failed: " + failure);
                StopServer();
                ShowError("MediPOS start nahi ho saka.\n\n" + failure.Message + "\n\nTafseel: " + LogFile);
                return 1;
            }

            BrowserSession session = OpenBrowser(appUrl);
            if (session == null)
            {
                // Default browser: we cannot tell when it is closed, so the server keeps
                // running until "Stop MediPOS" (MediPOS.exe --stop) or the PC shuts down.
                Log("No Edge/Chrome found, opened the default browser; server keeps running.");
                return 0;
            }

            session.WaitUntilClosed();
            Log("App window closed, stopping the server.");
            StopServer();
            GC.KeepAlive(mutex);
            return 0;
        }
    }

    /// <summary>
    /// The very first start on a PC can take a minute or two: the antivirus scans every
    /// new PHP file the first time it is read (seen: 2 s normally, 14 s+ the first time).
    /// </summary>
    const int StartTimeoutSeconds = 180;

    /// <summary>Prepares PHP, .env and the database, then starts the server and scheduler. Returns the app URL.</summary>
    static string StartServer()
    {
        StopServer(); // leftovers from a crash or a hard shutdown

        Dictionary<string, string> env = Prepare();

        string host = Get(env, "MEDIPOS_HOST", "127.0.0.1");
        int port;
        if (!int.TryParse(Get(env, "MEDIPOS_PORT", "8000"), out port)) port = 8000;
        int freePort = FindFreePort(host, port);
        if (freePort != port) Log("Port " + port + " is busy, using " + freePort);
        string url = "http://127.0.0.1:" + freePort;
        if (Get(env, "APP_URL", "") != url) SetEnvValue("APP_URL", url);

        Process server = StartPhpServer(host, freePort);
        Process scheduler = StartHidden("artisan schedule:work", AppDir);
        File.WriteAllText(StateFile, "url=" + url + "\r\nserver=" + ProcessTag(server) + "\r\nscheduler=" + ProcessTag(scheduler) + "\r\n");
        Log("Server pid " + server.Id + " on " + host + ":" + freePort + ", scheduler pid " + scheduler.Id);

        WaitUntilUp(server, url);
        return url;
    }

    /// <summary>Starts the server once, loads the login page and stops it, so the first real start is quick.</summary>
    static void WarmUp()
    {
        int port = FindFreePort("127.0.0.1", 8000);
        string url = "http://127.0.0.1:" + port;
        Process server = StartPhpServer("127.0.0.1", port);
        try
        {
            WaitUntilUp(server, url);
            try
            {
                HttpWebRequest req = (HttpWebRequest)WebRequest.Create(url + "/login");
                req.Timeout = StartTimeoutSeconds * 1000;
                req.Proxy = null;
                req.AllowAutoRedirect = true;
                using (WebResponse res = req.GetResponse()) { }
            }
            catch (WebException) { } // 403 on the activation page is fine: files are loaded
            Log("Warm-up done on " + url);
        }
        finally
        {
            KillTree(server.Id);
        }
    }

    static Process StartPhpServer(string host, int port)
    {
        string router = Path.Combine(AppDir, @"vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php");
        return StartHidden("-S " + host + ":" + port + " \"" + router + "\"", Path.Combine(AppDir, "public"));
    }

    static void WaitUntilUp(Process server, string url)
    {
        DateTime deadline = DateTime.Now.AddSeconds(StartTimeoutSeconds);
        while (DateTime.Now < deadline)
        {
            if (server.HasExited) throw new Exception("PHP server band ho gaya (exit code " + server.ExitCode + ").");
            if (IsUp(url)) return;
            Thread.Sleep(500);
        }
        throw new Exception("Server " + url + " par " + StartTimeoutSeconds + " second tak jawab nahi aaya.");
    }

    /// <summary>php.ini paths, .env, app key, SQLite file, migrations and base data.</summary>
    static Dictionary<string, string> Prepare()
    {
        if (!File.Exists(PhpExe)) throw new Exception("PHP nahi mila: " + PhpExe);
        FixPhpIni();
        Dictionary<string, string> env = EnsureEnv();

        if (Get(env, "APP_KEY", "") == "")
            Artisan("key:generate --force", "App key nahi ban saki.");

        string connection = Get(env, "DB_CONNECTION", "sqlite");
        if (connection == "sqlite" && Get(env, "DB_DATABASE", "") == "")
        {
            string db = Path.Combine(AppDir, @"database\database.sqlite");
            if (!File.Exists(db))
            {
                Log("Creating " + db);
                File.WriteAllBytes(db, new byte[0]);
            }
        }

        Artisan("migrate --force", "Database update nahi ho saka.");
        Artisan("db:seed --class=Database\\Seeders\\PrivilegeSeeder --force", "Database ki buniyadi settings nahi ban sakin.");
        if (!Directory.Exists(Path.Combine(AppDir, @"public\storage")))
            RunPhp("artisan storage:link", 120000); // optional (uploaded logos)

        return ReadKeyValues(Path.Combine(AppDir, ".env"));
    }

    static string WaitForRunningUrl(int seconds)
    {
        DateTime deadline = DateTime.Now.AddSeconds(seconds);
        while (DateTime.Now < deadline)
        {
            Dictionary<string, string> state = ReadKeyValues(StateFile);
            string url = Get(state, "url", "");
            if (url != "" && IsUp(url)) return url;
            Thread.Sleep(500);
        }
        return null;
    }

    // ------------------------------------------------------------------ stop

    static void StopServer()
    {
        Dictionary<string, string> state = ReadKeyValues(StateFile);
        foreach (string key in new string[] { "server", "scheduler" })
        {
            // "pid:startTicks": the start time proves the pid was not reused after a reboot.
            string[] tag = Get(state, key, "").Split(':');
            int pid;
            long ticks;
            if (tag.Length != 2 || !int.TryParse(tag[0], out pid) || !long.TryParse(tag[1], out ticks)) continue;
            try
            {
                Process p = Process.GetProcessById(pid);
                if (p.StartTime.ToUniversalTime().Ticks != ticks) continue;
                Log("Stopping " + key + " pid " + pid);
                KillTree(pid);
            }
            catch (ArgumentException) { } // already gone
            catch (Exception ex) { Log("Could not stop " + key + ": " + ex.Message); }
        }
        try { if (File.Exists(StateFile)) File.Delete(StateFile); } catch { }
    }

    /// <summary>Closes other MediPOS.exe launchers from this folder (used by --stop and the installer).</summary>
    static void StopLaunchers()
    {
        Process self = Process.GetCurrentProcess();
        string selfPath = Path.GetFullPath(Application.ExecutablePath);
        foreach (Process p in Process.GetProcessesByName(self.ProcessName))
        {
            if (p.Id == self.Id) continue;
            try
            {
                if (string.Equals(Path.GetFullPath(p.MainModule.FileName), selfPath, StringComparison.OrdinalIgnoreCase))
                {
                    p.Kill();
                    p.WaitForExit(5000);
                }
            }
            catch (Exception ex) { Log("Could not stop launcher " + p.Id + ": " + ex.Message); }
        }
    }

    static void KillTree(int pid)
    {
        ProcessStartInfo psi = new ProcessStartInfo("taskkill.exe", "/T /F /PID " + pid);
        psi.UseShellExecute = false;
        psi.CreateNoWindow = true;
        using (Process p = Process.Start(psi)) { p.WaitForExit(10000); }
    }

    // ------------------------------------------------------------------ php

    /// <summary>
    /// Starts a long-running PHP process without a window. It runs under cmd.exe so its
    /// stdin/stdout/stderr are NUL: a GUI app has no console handles to pass on, and
    /// pipes nobody reads would fill up and block the server.
    /// </summary>
    static Process StartHidden(string args, string workDir)
    {
        string command = "/d /s /c \"\"" + PhpExe + "\" " + args + " < NUL > NUL 2>&1\"";
        ProcessStartInfo psi = new ProcessStartInfo(Path.Combine(Environment.SystemDirectory, "cmd.exe"), command);
        psi.WorkingDirectory = workDir;
        psi.UseShellExecute = false;
        psi.CreateNoWindow = true;
        return Process.Start(psi);
    }

    static string ProcessTag(Process p)
    {
        return p.Id + ":" + p.StartTime.ToUniversalTime().Ticks;
    }

    static void Artisan(string args, string message)
    {
        string output;
        int code = RunPhp("artisan " + args, 300000, out output);
        if (code != 0) throw new Exception(message + "\n\n" + LastLines(output, 6));
    }

    static int RunPhp(string args, int timeoutMs)
    {
        string ignored;
        return RunPhp(args, timeoutMs, out ignored);
    }

    static int RunPhp(string args, int timeoutMs, out string output)
    {
        ProcessStartInfo psi = new ProcessStartInfo(PhpExe, args);
        psi.WorkingDirectory = AppDir;
        psi.UseShellExecute = false;
        psi.CreateNoWindow = true;
        psi.RedirectStandardOutput = true;
        psi.RedirectStandardError = true;
        // A GUI app has no stdin; PHP must get a real (empty) one or it can hang.
        psi.RedirectStandardInput = true;
        psi.EnvironmentVariables["NO_COLOR"] = "1";

        StringBuilder sb = new StringBuilder();
        object gate = new object();
        using (Process p = new Process())
        {
            p.StartInfo = psi;
            p.OutputDataReceived += delegate (object s, DataReceivedEventArgs e) { if (e.Data != null) lock (gate) sb.AppendLine(e.Data); };
            p.ErrorDataReceived += delegate (object s, DataReceivedEventArgs e) { if (e.Data != null) lock (gate) sb.AppendLine(e.Data); };
            p.Start();
            p.StandardInput.Close();
            p.BeginOutputReadLine();
            p.BeginErrorReadLine();
            if (!p.WaitForExit(timeoutMs))
            {
                try { p.Kill(); } catch { }
                output = sb.ToString();
                Log("php " + args + " timed out\r\n" + output);
                return -1;
            }
            p.WaitForExit();
            lock (gate) output = sb.ToString();
            Log("php " + args + " -> " + p.ExitCode + (output.Trim() == "" ? "" : "\r\n" + output.TrimEnd()));
            return p.ExitCode;
        }
    }

    /// <summary>php.ini paths must be absolute: PHP resolves relative ones against the current folder.</summary>
    static void FixPhpIni()
    {
        string ini = Path.Combine(AppDir, @"php\php.ini");
        if (!File.Exists(ini)) return;
        string phpDir = Path.Combine(AppDir, "php");
        string ca = Path.Combine(phpDir, @"extras\ssl\cacert.pem");
        string text = File.ReadAllText(ini);
        string fixedText = SetIni(text, "extension_dir", Path.Combine(phpDir, "ext"));
        fixedText = SetIni(fixedText, "curl.cainfo", ca);
        fixedText = SetIni(fixedText, "openssl.cafile", ca);
        // OPcache file cache: fallback when Windows ASLR blocks the shared memory cache.
        string opcacheDir = Path.Combine(AppDir, @"storage\framework\opcache");
        try { Directory.CreateDirectory(opcacheDir); } catch (Exception ex) { Log("Could not create " + opcacheDir + ": " + ex.Message); }
        fixedText = SetIni(fixedText, "opcache.file_cache", opcacheDir);
        if (fixedText != text)
        {
            try { File.WriteAllText(ini, fixedText); Log("php.ini paths updated"); }
            catch (Exception ex) { Log("Could not update php.ini: " + ex.Message); }
        }
    }

    static string SetIni(string text, string key, string value)
    {
        Regex re = new Regex("^[ \\t]*" + Regex.Escape(key) + "[ \\t]*=.*$", RegexOptions.Multiline);
        string line = key + " = \"" + value + "\"";
        return re.IsMatch(text) ? re.Replace(text, line.Replace("$", "$$"), 1) : text + "\r\n" + line + "\r\n";
    }

    // ------------------------------------------------------------------ .env

    static Dictionary<string, string> EnsureEnv()
    {
        string envFile = Path.Combine(AppDir, ".env");
        if (!File.Exists(envFile))
        {
            string template = Path.Combine(AppDir, ".env.client");
            if (!File.Exists(template)) throw new Exception(".env aur .env.client dono nahi mile.");
            File.Copy(template, envFile);
            Log("Created .env from .env.client");
        }
        return ReadKeyValues(envFile);
    }

    static void SetEnvValue(string key, string value)
    {
        string envFile = Path.Combine(AppDir, ".env");
        string text = File.ReadAllText(envFile);
        Regex re = new Regex("^" + Regex.Escape(key) + "=.*$", RegexOptions.Multiline);
        string line = key + "=" + value;
        text = re.IsMatch(text) ? re.Replace(text, line.Replace("$", "$$"), 1) : text.TrimEnd() + "\r\n" + line + "\r\n";
        File.WriteAllText(envFile, text);
    }

    static Dictionary<string, string> ReadKeyValues(string file)
    {
        Dictionary<string, string> values = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);
        if (!File.Exists(file)) return values;
        foreach (string raw in File.ReadAllLines(file))
        {
            string line = raw.Trim();
            if (line == "" || line.StartsWith("#")) continue;
            int eq = line.IndexOf('=');
            if (eq <= 0) continue;
            string value = line.Substring(eq + 1).Trim();
            if (value.Length >= 2 && (value[0] == '"' || value[0] == '\'') && value[value.Length - 1] == value[0])
                value = value.Substring(1, value.Length - 2);
            values[line.Substring(0, eq).Trim()] = value;
        }
        return values;
    }

    static string Get(Dictionary<string, string> d, string key, string fallback)
    {
        string v;
        return d.TryGetValue(key, out v) && v != null && v.Trim() != "" ? v.Trim() : fallback;
    }

    // ------------------------------------------------------------------ network

    static int FindFreePort(string host, int port)
    {
        IPAddress address = host == "0.0.0.0" ? IPAddress.Any : IPAddress.Loopback;
        for (int p = port; p < port + 20; p++)
        {
            try
            {
                TcpListener l = new TcpListener(address, p);
                l.Start();
                l.Stop();
                return p;
            }
            catch (SocketException) { }
        }
        throw new Exception("Port " + port + " se " + (port + 19) + " tak sab masroof hain. .env mein MEDIPOS_PORT badlen.");
    }

    static bool IsUp(string url)
    {
        try
        {
            HttpWebRequest req = (HttpWebRequest)WebRequest.Create(url + "/up");
            req.Timeout = 15000; // the first request can be slow (see StartTimeoutSeconds)
            req.Proxy = null;
            using (HttpWebResponse res = (HttpWebResponse)req.GetResponse())
                return res.StatusCode == HttpStatusCode.OK;
        }
        catch { return false; }
    }

    // ------------------------------------------------------------------ browser

    static BrowserSession OpenBrowser(string url)
    {
        string exe = FindBrowser();
        if (exe == null)
        {
            Process.Start(url);
            return null;
        }

        // A profile of its own keeps MediPOS apart from the user's browsing and lets us
        // see when its last window is closed.
        string profile = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), @"MediPOS\Browser");
        Directory.CreateDirectory(profile);
        string args = "--app=" + url + " --user-data-dir=\"" + profile + "\" --no-first-run --no-default-browser-check"
                    + " --disable-background-mode --disable-features=Translate --start-maximized";
        Log("Opening " + exe + " " + args);
        Process.Start(new ProcessStartInfo(exe, args) { UseShellExecute = false });
        return new BrowserSession(Path.GetFileName(exe), profile);
    }

    static string FindBrowser()
    {
        string pf86 = Environment.GetFolderPath(Environment.SpecialFolder.ProgramFilesX86);
        string pf = Environment.GetEnvironmentVariable("ProgramW6432") ?? Environment.GetFolderPath(Environment.SpecialFolder.ProgramFiles);
        string local = Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData);
        string[] candidates = {
            AppPath("msedge.exe"),
            Path.Combine(pf86, @"Microsoft\Edge\Application\msedge.exe"),
            Path.Combine(pf, @"Microsoft\Edge\Application\msedge.exe"),
            AppPath("chrome.exe"),
            Path.Combine(pf, @"Google\Chrome\Application\chrome.exe"),
            Path.Combine(pf86, @"Google\Chrome\Application\chrome.exe"),
            Path.Combine(local, @"Google\Chrome\Application\chrome.exe"),
        };
        foreach (string c in candidates)
            if (!string.IsNullOrEmpty(c) && File.Exists(c)) return c;
        return null;
    }

    static string AppPath(string exe)
    {
        foreach (Microsoft.Win32.RegistryKey root in new Microsoft.Win32.RegistryKey[] { Microsoft.Win32.Registry.LocalMachine, Microsoft.Win32.Registry.CurrentUser })
        {
            try
            {
                using (Microsoft.Win32.RegistryKey k = root.OpenSubKey(@"SOFTWARE\Microsoft\Windows\CurrentVersion\App Paths\" + exe))
                {
                    if (k != null)
                    {
                        string v = k.GetValue("") as string;
                        if (!string.IsNullOrEmpty(v)) return v.Trim('"');
                    }
                }
            }
            catch { }
        }
        return null;
    }

    class BrowserSession
    {
        readonly string exeName;
        readonly string profile;

        public BrowserSession(string exeName, string profile)
        {
            this.exeName = exeName;
            this.profile = profile;
        }

        /// <summary>Blocks until no browser process uses the MediPOS profile any more.</summary>
        public void WaitUntilClosed()
        {
            // Give the browser time to start.
            DateTime startBy = DateTime.Now.AddSeconds(30);
            while (!IsOpen() && DateTime.Now < startBy) Thread.Sleep(500);

            int misses = 0;
            while (misses < 2)
            {
                Thread.Sleep(2000);
                misses = IsOpen() ? 0 : misses + 1;
            }
        }

        bool IsOpen()
        {
            try
            {
                string query = "SELECT CommandLine FROM Win32_Process WHERE Name = '" + exeName.Replace("'", "") + "'";
                using (ManagementObjectSearcher searcher = new ManagementObjectSearcher(query))
                {
                    foreach (ManagementObject mo in searcher.Get())
                    {
                        string cmd = mo["CommandLine"] as string;
                        if (cmd != null && cmd.IndexOf(profile, StringComparison.OrdinalIgnoreCase) >= 0) return true;
                    }
                }
                return false;
            }
            catch (Exception ex)
            {
                Log("Browser check failed: " + ex.Message);
                return true; // never stop the server because of a WMI hiccup
            }
        }
    }

    // ------------------------------------------------------------------ helpers

    static string PathHash(string path)
    {
        uint h = 2166136261;
        foreach (char c in path.ToLowerInvariant()) { h ^= c; h *= 16777619; }
        return h.ToString("x8");
    }

    static string LastLines(string text, int count)
    {
        string[] lines = (text ?? "").Trim().Split('\n');
        int start = Math.Max(0, lines.Length - count);
        return string.Join("\n", lines, start, lines.Length - start).Trim();
    }

    static readonly object logGate = new object();

    static void Log(string message)
    {
        try
        {
            lock (logGate)
            {
                Directory.CreateDirectory(Path.GetDirectoryName(LogFile));
                File.AppendAllText(LogFile, "[" + DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss") + "] " + message + "\r\n");
            }
        }
        catch { }
    }

    static void ShowError(string message)
    {
        MessageBox.Show(message, "MediPOS", MessageBoxButtons.OK, MessageBoxIcon.Error);
    }

    static Icon AppIcon()
    {
        try { return Icon.ExtractAssociatedIcon(Application.ExecutablePath); } catch { return null; }
    }

    class Splash : Form
    {
        public Splash()
        {
            Text = "MediPOS";
            Icon = AppIcon();
            FormBorderStyle = FormBorderStyle.FixedSingle;
            ControlBox = false;
            StartPosition = FormStartPosition.CenterScreen;
            ClientSize = new Size(380, 110);
            BackColor = Color.White;
            ShowInTaskbar = true;
            TopMost = true;

            Label title = new Label();
            title.Text = "MediPOS";
            title.Font = new Font("Segoe UI", 16f, FontStyle.Bold);
            title.ForeColor = Color.FromArgb(59, 130, 246);
            title.AutoSize = true;
            title.Location = new Point(20, 16);
            Controls.Add(title);

            Label text = new Label();
            text.Text = "Start ho raha hai... (pehli dafa 1-2 minute lag sakte hain)";
            text.Font = new Font("Segoe UI", 10f);
            text.AutoSize = true;
            text.Location = new Point(22, 56);
            Controls.Add(text);

            ProgressBar bar = new ProgressBar();
            bar.Style = ProgressBarStyle.Marquee;
            bar.MarqueeAnimationSpeed = 30;
            bar.SetBounds(22, 82, 336, 10);
            Controls.Add(bar);
        }
    }
}

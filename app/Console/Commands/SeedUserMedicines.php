<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Category;
use App\Models\Medicine;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class SeedUserMedicines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:seed-user-medicines {user_id : The ID of the user/store to seed for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed common Pakistani medicine categories and medicines for a specific user/store';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = $this->argument('user_id');

        // Verify if user exists
        $user = User::find($userId);
        if (!$user) {
            $this->error("User with ID {$userId} does not exist in the database.");
            return Command::FAILURE;
        }

        $this->info("Seeding comprehensive categories and medicines for User: {$user->name} (ID: {$userId})...");

        // Create or find a dummy supplier for this user
        $supplier = Supplier::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->where('name', 'General Pharma Distributor')
            ->first();

        if (!$supplier) {
            $supplier = Supplier::create([
                'user_id' => $userId,
                'name' => 'General Pharma Distributor',
                'company_name' => 'General Pharma',
                'phone' => '03001234567',
                'email' => 'distributor@pharmapk.com',
                'address' => 'Karkhana Bazar, Faisalabad',
            ]);
        }

        // Define categories and their medicines (135+ medicines covering 80% to 90% of Pak pharmacy sales)
        $data = [
            [
                'category' => [
                    'name' => 'Analgesics & NSAIDs',
                    'description' => 'Pain relievers and anti-inflammatory medicines (درد اور بخار کی ادویات)',
                    'color_tag' => 'red',
                ],
                'medicines' => [
                    ['name' => 'Panadol 500mg Tab', 'generic_name' => 'Paracetamol', 'company' => 'GSK', 'barcode' => '896100100001', 'purchase_price' => 30.00, 'sale_price' => 35.00, 'requires_prescription' => false, 'rack' => 'Rack A-1', 'description' => 'For fever and body pain.'],
                    ['name' => 'Panadol Extra Tab', 'generic_name' => 'Paracetamol + Caffeine', 'company' => 'GSK', 'barcode' => '896100100002', 'purchase_price' => 42.00, 'sale_price' => 48.00, 'requires_prescription' => false, 'rack' => 'Rack A-1', 'description' => 'Extra relief for headache.'],
                    ['name' => 'Panadol CF Tab', 'generic_name' => 'Paracetamol + Pseudoephedrine', 'company' => 'GSK', 'barcode' => '896100100003', 'purchase_price' => 50.00, 'sale_price' => 60.00, 'requires_prescription' => false, 'rack' => 'Rack A-1', 'description' => 'For cold and flu relief.'],
                    ['name' => 'Brufen 400mg Tab', 'generic_name' => 'Ibuprofen', 'company' => 'Abbott', 'barcode' => '896100100004', 'purchase_price' => 85.00, 'sale_price' => 100.00, 'requires_prescription' => false, 'rack' => 'Rack A-2', 'description' => 'Painkiller for joint and muscle pain.'],
                    ['name' => 'Brufen 200mg Tab', 'generic_name' => 'Ibuprofen', 'company' => 'Abbott', 'barcode' => '896100100005', 'purchase_price' => 45.00, 'sale_price' => 55.00, 'requires_prescription' => false, 'rack' => 'Rack A-2', 'description' => 'Mild anti-inflammatory.'],
                    ['name' => 'Brufen DS Syrup', 'generic_name' => 'Ibuprofen', 'company' => 'Abbott', 'barcode' => '896100100006', 'purchase_price' => 70.00, 'sale_price' => 85.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Anti-inflammatory syrup for kids.'],
                    ['name' => 'Ponstan 250mg Tab', 'generic_name' => 'Mefenamic Acid', 'company' => 'Pfizer', 'barcode' => '896100100007', 'purchase_price' => 25.00, 'sale_price' => 30.00, 'requires_prescription' => false, 'rack' => 'Rack A-1', 'description' => 'Commonly used for toothache and menstrual pain.'],
                    ['name' => 'Ponstan Forte 500mg Tab', 'generic_name' => 'Mefenamic Acid', 'company' => 'Pfizer', 'barcode' => '896100100008', 'purchase_price' => 55.00, 'sale_price' => 65.00, 'requires_prescription' => false, 'rack' => 'Rack A-1', 'description' => 'Double strength painkiller.'],
                    ['name' => 'Disprin Tab', 'generic_name' => 'Aspirin', 'company' => 'Reckitt Benckiser', 'barcode' => '896100100009', 'purchase_price' => 10.00, 'sale_price' => 12.00, 'requires_prescription' => false, 'rack' => 'Rack A-3', 'description' => 'Soluble aspirin for instant relief.'],
                    ['name' => 'Caflam 50mg Tab', 'generic_name' => 'Diclofenac Potassium', 'company' => 'Novartis', 'barcode' => '896100100010', 'purchase_price' => 180.00, 'sale_price' => 210.00, 'requires_prescription' => false, 'rack' => 'Rack A-2', 'description' => 'Fast pain relief.'],
                    ['name' => 'Voltral 50mg Tab', 'generic_name' => 'Diclofenac Sodium', 'company' => 'Novartis', 'barcode' => '896100100011', 'purchase_price' => 150.00, 'sale_price' => 175.00, 'requires_prescription' => false, 'rack' => 'Rack A-2', 'description' => 'For chronic arthritis and pain.'],
                    ['name' => 'Voltral Emulgel', 'generic_name' => 'Diclofenac Diethylammonium', 'company' => 'Novartis', 'barcode' => '896100100012', 'purchase_price' => 240.00, 'sale_price' => 280.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Topical gel for joint pain.'],
                    ['name' => 'Nims 100mg Tab', 'generic_name' => 'Nimesulide', 'company' => 'Sami', 'barcode' => '896100100013', 'purchase_price' => 120.00, 'sale_price' => 140.00, 'requires_prescription' => false, 'rack' => 'Rack A-3', 'description' => 'Highly effective pain relief.'],
                    ['name' => 'Synflex Tab', 'generic_name' => 'Naproxen Sodium', 'company' => 'Martin Dow', 'barcode' => '896100100014', 'purchase_price' => 160.00, 'sale_price' => 190.00, 'requires_prescription' => false, 'rack' => 'Rack A-2', 'description' => 'Long-lasting pain relief.'],
                    ['name' => 'Solpadeine Tab', 'generic_name' => 'Paracetamol + Codeine', 'company' => 'GSK', 'barcode' => '896100100015', 'purchase_price' => 95.00, 'sale_price' => 110.00, 'requires_prescription' => true, 'rack' => 'Rack A-1', 'description' => 'Prescription pain reliever.'],
                    ['name' => 'Tramal Cap 50mg', 'generic_name' => 'Tramadol', 'company' => 'Searle', 'barcode' => '896100100016', 'purchase_price' => 210.00, 'sale_price' => 250.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'Strong prescription opioid analgesic.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Antibiotics',
                    'description' => 'Bacterial infection treatments (جراثیم کش ادویات)',
                    'color_tag' => 'blue',
                ],
                'medicines' => [
                    ['name' => 'Augmentin 625mg Tab', 'generic_name' => 'Co-Amoxiclav', 'company' => 'GSK', 'barcode' => '896100200001', 'purchase_price' => 290.00, 'sale_price' => 340.00, 'requires_prescription' => true, 'rack' => 'Rack B-1', 'description' => 'Broad spectrum antibiotic.'],
                    ['name' => 'Augmentin 1g Tab', 'generic_name' => 'Co-Amoxiclav', 'company' => 'GSK', 'barcode' => '896100200002', 'purchase_price' => 450.00, 'sale_price' => 520.00, 'requires_prescription' => true, 'rack' => 'Rack B-1', 'description' => 'Double strength broad spectrum antibiotic.'],
                    ['name' => 'Augmentin DS Syrup', 'generic_name' => 'Co-Amoxiclav', 'company' => 'GSK', 'barcode' => '896100200003', 'purchase_price' => 190.00, 'sale_price' => 220.00, 'requires_prescription' => true, 'rack' => 'Rack Liquids', 'description' => 'Antibiotic syrup for children.'],
                    ['name' => 'Novidat 500mg Tab', 'generic_name' => 'Ciprofloxacin', 'company' => 'Sami', 'barcode' => '896100200004', 'purchase_price' => 210.00, 'sale_price' => 240.00, 'requires_prescription' => true, 'rack' => 'Rack B-2', 'description' => 'Quinolone antibiotic for typhoid and UTI.'],
                    ['name' => 'Novidat 250mg Tab', 'generic_name' => 'Ciprofloxacin', 'company' => 'Sami', 'barcode' => '896100200005', 'purchase_price' => 110.00, 'sale_price' => 130.00, 'requires_prescription' => true, 'rack' => 'Rack B-2', 'description' => 'Mild typhoid/UTI treatment.'],
                    ['name' => 'Ciproxin 500mg Tab', 'generic_name' => 'Ciprofloxacin', 'company' => 'Bayer', 'barcode' => '896100200006', 'purchase_price' => 310.00, 'sale_price' => 360.00, 'requires_prescription' => true, 'rack' => 'Rack B-2', 'description' => 'Research brand ciprofloxacin.'],
                    ['name' => 'Azomax 500mg Tab', 'generic_name' => 'Azithromycin', 'company' => 'Highnoon', 'barcode' => '896100200007', 'purchase_price' => 250.00, 'sale_price' => 290.00, 'requires_prescription' => true, 'rack' => 'Rack B-3', 'description' => 'Macrolide for chest and throat infections.'],
                    ['name' => 'Azomax 250mg Tab', 'generic_name' => 'Azithromycin', 'company' => 'Highnoon', 'barcode' => '896100200008', 'purchase_price' => 140.00, 'sale_price' => 165.00, 'requires_prescription' => true, 'rack' => 'Rack B-3', 'description' => 'Mild azithromycin dose.'],
                    ['name' => 'Amoxil 500mg Cap', 'generic_name' => 'Amoxicillin', 'company' => 'GSK', 'barcode' => '896100200009', 'purchase_price' => 90.00, 'sale_price' => 105.00, 'requires_prescription' => true, 'rack' => 'Rack B-1', 'description' => 'Penicillin antibiotic.'],
                    ['name' => 'Velosef 500mg Cap', 'generic_name' => 'Cephradine', 'company' => 'GSK', 'barcode' => '896100200010', 'purchase_price' => 195.00, 'sale_price' => 225.00, 'requires_prescription' => true, 'rack' => 'Rack B-1', 'description' => 'First generation cephalosporin for throat/wounds.'],
                    ['name' => 'Velosef 250mg Cap', 'generic_name' => 'Cephradine', 'company' => 'GSK', 'barcode' => '896100200011', 'purchase_price' => 100.00, 'sale_price' => 120.00, 'requires_prescription' => true, 'rack' => 'Rack B-1', 'description' => 'Cephalosporin for children/mild infections.'],
                    ['name' => 'Leflox 500mg Tab', 'generic_name' => 'Levofloxacin', 'company' => 'Getz', 'barcode' => '896100200012', 'purchase_price' => 260.00, 'sale_price' => 300.00, 'requires_prescription' => true, 'rack' => 'Rack B-2', 'description' => 'For chronic bronchitis & sinus infections.'],
                    ['name' => 'Leflox 250mg Tab', 'generic_name' => 'Levofloxacin', 'company' => 'Getz', 'barcode' => '896100200013', 'purchase_price' => 140.00, 'sale_price' => 165.00, 'requires_prescription' => true, 'rack' => 'Rack B-2', 'description' => 'Lower dosage levofloxacin.'],
                    ['name' => 'Klaricid 250mg Tab', 'generic_name' => 'Clarithromycin', 'company' => 'Abbott', 'barcode' => '896100200014', 'purchase_price' => 280.00, 'sale_price' => 330.00, 'requires_prescription' => true, 'rack' => 'Rack B-3', 'description' => 'For respiratory tract infections.'],
                    ['name' => 'Klaricid 500mg Tab', 'generic_name' => 'Clarithromycin', 'company' => 'Abbott', 'barcode' => '896100200015', 'purchase_price' => 520.00, 'sale_price' => 600.00, 'requires_prescription' => true, 'rack' => 'Rack B-3', 'description' => 'Double strength macrolide.'],
                    ['name' => 'Vibramycin 100mg Cap', 'generic_name' => 'Doxycycline', 'company' => 'Pfizer', 'barcode' => '896100200016', 'purchase_price' => 65.00, 'sale_price' => 80.00, 'requires_prescription' => true, 'rack' => 'Rack B-3', 'description' => 'Tetracycline for chest and acne.'],
                    ['name' => 'Zinnat 250mg Tab', 'generic_name' => 'Cefuroxime Axetil', 'company' => 'GSK', 'barcode' => '896100200017', 'purchase_price' => 350.00, 'sale_price' => 400.00, 'requires_prescription' => true, 'rack' => 'Rack B-1', 'description' => 'Cephalosporin antibiotic.'],
                    ['name' => 'Zinnat 500mg Tab', 'generic_name' => 'Cefuroxime Axetil', 'company' => 'GSK', 'barcode' => '896100200018', 'purchase_price' => 620.00, 'sale_price' => 700.00, 'requires_prescription' => true, 'rack' => 'Rack B-1', 'description' => 'Highly potent cephalosporin antibiotic.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Gastrointestinal',
                    'description' => 'For acidity, digestion, and stomach issues (معدہ اور ہاضمہ)',
                    'color_tag' => 'yellow',
                ],
                'medicines' => [
                    ['name' => 'Risek 20mg Cap', 'generic_name' => 'Omeprazole', 'company' => 'Getz', 'barcode' => '896100300001', 'purchase_price' => 150.00, 'sale_price' => 180.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => 'Acidity regulator.'],
                    ['name' => 'Risek 40mg Cap', 'generic_name' => 'Omeprazole', 'company' => 'Getz', 'barcode' => '896100300002', 'purchase_price' => 250.00, 'sale_price' => 290.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => 'For severe GERD/ulcer.'],
                    ['name' => 'Risek Insta Sachet', 'generic_name' => 'Omeprazole + Sodium Bicarb', 'company' => 'Getz', 'barcode' => '896100300003', 'purchase_price' => 25.00, 'sale_price' => 30.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => 'Fast acting instant liquid powder.'],
                    ['name' => 'Losec 20mg Cap', 'generic_name' => 'Omeprazole', 'company' => 'Abbott', 'barcode' => '896100300004', 'purchase_price' => 290.00, 'sale_price' => 340.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => 'Original research brand for acidity.'],
                    ['name' => 'Nexum 20mg Cap', 'generic_name' => 'Esomeprazole', 'company' => 'Getz', 'barcode' => '896100300005', 'purchase_price' => 180.00, 'sale_price' => 210.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => 'Next-gen PPI for acid reduction.'],
                    ['name' => 'Nexum 40mg Cap', 'generic_name' => 'Esomeprazole', 'company' => 'Getz', 'barcode' => '896100300006', 'purchase_price' => 280.00, 'sale_price' => 320.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => 'Double strength PPI.'],
                    ['name' => 'Esome 20mg Cap', 'generic_name' => 'Esomeprazole', 'company' => 'Sami', 'barcode' => '896100300007', 'purchase_price' => 140.00, 'sale_price' => 165.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => 'Local brand of esomeprazole.'],
                    ['name' => 'Esome 40mg Cap', 'generic_name' => 'Esomeprazole', 'company' => 'Sami', 'barcode' => '896100300008', 'purchase_price' => 230.00, 'sale_price' => 270.00, 'requires_prescription' => false, 'rack' => 'Rack E-1', 'description' => '40mg local brand esomeprazole.'],
                    ['name' => 'Flagyl 400mg Tab', 'generic_name' => 'Metronidazole', 'company' => 'Sanofi', 'barcode' => '896100300009', 'purchase_price' => 25.00, 'sale_price' => 30.00, 'requires_prescription' => false, 'rack' => 'Rack E-2', 'description' => 'For diarrhea and dysentery.'],
                    ['name' => 'Flagyl Suspension', 'generic_name' => 'Metronidazole', 'company' => 'Sanofi', 'barcode' => '896100300010', 'purchase_price' => 45.00, 'sale_price' => 55.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Diarrhea syrup for kids.'],
                    ['name' => 'Gaviscon Liquid', 'generic_name' => 'Sodium Alginate', 'company' => 'Reckitt Benckiser', 'barcode' => '896100300011', 'purchase_price' => 140.00, 'sale_price' => 165.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'For instant heartburn relief.'],
                    ['name' => 'Mucaine Suspension', 'generic_name' => 'Oxetacaine + Antacids', 'company' => 'Pfizer', 'barcode' => '896100300012', 'purchase_price' => 120.00, 'sale_price' => 145.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Stomach pain reliever suspension.'],
                    ['name' => 'Entamizole Tab', 'generic_name' => 'Metronidazole + Diloxanide', 'company' => 'Abbott', 'barcode' => '896100300013', 'purchase_price' => 35.00, 'sale_price' => 42.00, 'requires_prescription' => false, 'rack' => 'Rack E-2', 'description' => 'Amoebic dysentery treatment.'],
                    ['name' => 'Entamizole DS Tab', 'generic_name' => 'Metronidazole + Diloxanide', 'company' => 'Abbott', 'barcode' => '896100300014', 'purchase_price' => 60.00, 'sale_price' => 70.00, 'requires_prescription' => false, 'rack' => 'Rack E-2', 'description' => 'Double strength amoebic treatment.'],
                    ['name' => 'Zantac 150mg Tab', 'generic_name' => 'Ranitidine', 'company' => 'GSK', 'barcode' => '896100300015', 'purchase_price' => 45.00, 'sale_price' => 55.00, 'requires_prescription' => false, 'rack' => 'Rack E-2', 'description' => 'H2 blocker for stomach issues.'],
                    ['name' => 'Motilium 10mg Tab', 'generic_name' => 'Domperidone', 'company' => 'Searle', 'barcode' => '896100300016', 'purchase_price' => 80.00, 'sale_price' => 95.00, 'requires_prescription' => false, 'rack' => 'Rack E-2', 'description' => 'To control nausea and vomiting.'],
                    ['name' => 'Gravinate 50mg Tab', 'generic_name' => 'Dimenhydrinate', 'company' => 'Searle', 'barcode' => '896100300017', 'purchase_price' => 15.00, 'sale_price' => 20.00, 'requires_prescription' => false, 'rack' => 'Rack E-2', 'description' => 'For motion sickness.'],
                    ['name' => 'Gravinate Liquid', 'generic_name' => 'Dimenhydrinate', 'company' => 'Searle', 'barcode' => '896100300018', 'purchase_price' => 40.00, 'sale_price' => 50.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Nausea syrup for children.'],
                    ['name' => 'Heptalac Syrup', 'generic_name' => 'Lactulose', 'company' => 'Searle', 'barcode' => '896100300019', 'purchase_price' => 130.00, 'sale_price' => 155.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Laxative syrup.'],
                    ['name' => 'Cremaffin Syrup', 'generic_name' => 'Liquid Paraffin + Magnesium', 'company' => 'Abbott', 'barcode' => '896100300020', 'purchase_price' => 150.00, 'sale_price' => 180.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Stool softener laxative.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Cardiovascular',
                    'description' => 'Heart, blood pressure and cholesterol (دل اور بلڈ پریشر)',
                    'color_tag' => 'green',
                ],
                'medicines' => [
                    ['name' => 'Concor 2.5mg Tab', 'generic_name' => 'Bisoprolol Fumarate', 'company' => 'Merck', 'barcode' => '896100400001', 'purchase_price' => 90.00, 'sale_price' => 110.00, 'requires_prescription' => true, 'rack' => 'Rack C-1', 'description' => 'Beta-blocker for hypertension.'],
                    ['name' => 'Concor 5mg Tab', 'generic_name' => 'Bisoprolol Fumarate', 'company' => 'Merck', 'barcode' => '896100400002', 'purchase_price' => 140.00, 'sale_price' => 165.00, 'requires_prescription' => true, 'rack' => 'Rack C-1', 'description' => 'For hypertension management.'],
                    ['name' => 'Concor 10mg Tab', 'generic_name' => 'Bisoprolol Fumarate', 'company' => 'Merck', 'barcode' => '896100400003', 'purchase_price' => 220.00, 'sale_price' => 260.00, 'requires_prescription' => true, 'rack' => 'Rack C-1', 'description' => 'High dose beta-blocker.'],
                    ['name' => 'Lipiget 10mg Tab', 'generic_name' => 'Atorvastatin', 'company' => 'Getz', 'barcode' => '896100400004', 'purchase_price' => 150.00, 'sale_price' => 180.00, 'requires_prescription' => true, 'rack' => 'Rack C-2', 'description' => 'For lowering high cholesterol.'],
                    ['name' => 'Lipiget 20mg Tab', 'generic_name' => 'Atorvastatin', 'company' => 'Getz', 'barcode' => '896100400005', 'purchase_price' => 260.00, 'sale_price' => 310.00, 'requires_prescription' => true, 'rack' => 'Rack C-2', 'description' => 'Double strength statin.'],
                    ['name' => 'Loprin 75mg Tab', 'generic_name' => 'Aspirin', 'company' => 'Highnoon', 'barcode' => '896100400006', 'purchase_price' => 12.00, 'sale_price' => 15.00, 'requires_prescription' => false, 'rack' => 'Rack C-1', 'description' => 'Low-dose cardiorespiratory support.'],
                    ['name' => 'Loprin 150mg Tab', 'generic_name' => 'Aspirin', 'company' => 'Highnoon', 'barcode' => '896100400007', 'purchase_price' => 18.00, 'sale_price' => 22.00, 'requires_prescription' => false, 'rack' => 'Rack C-1', 'description' => 'Blood thinner.'],
                    ['name' => 'Capoten 25mg Tab', 'generic_name' => 'Captopril', 'company' => 'Bristol-Myers', 'barcode' => '896100400008', 'purchase_price' => 80.00, 'sale_price' => 95.00, 'requires_prescription' => true, 'rack' => 'Rack C-2', 'description' => 'ACE inhibitor for BP.'],
                    ['name' => 'Softavas 5mg Tab', 'generic_name' => 'Amlodipine', 'company' => 'Hilton', 'barcode' => '896100400009', 'purchase_price' => 90.00, 'sale_price' => 110.00, 'requires_prescription' => true, 'rack' => 'Rack C-3', 'description' => 'Calcium channel blocker for BP.'],
                    ['name' => 'Softavas 10mg Tab', 'generic_name' => 'Amlodipine', 'company' => 'Hilton', 'barcode' => '896100400010', 'purchase_price' => 160.00, 'sale_price' => 190.00, 'requires_prescription' => true, 'rack' => 'Rack C-3', 'description' => 'High dose calcium channel blocker.'],
                    ['name' => 'Exforge 5/80mg Tab', 'generic_name' => 'Amlodipine + Valsartan', 'company' => 'Novartis', 'barcode' => '896100400011', 'purchase_price' => 450.00, 'sale_price' => 520.00, 'requires_prescription' => true, 'rack' => 'Rack C-2', 'description' => 'Combination antihypertensive.'],
                    ['name' => 'Exforge 5/160mg Tab', 'generic_name' => 'Amlodipine + Valsartan', 'company' => 'Novartis', 'barcode' => '896100400012', 'purchase_price' => 590.00, 'sale_price' => 680.00, 'requires_prescription' => true, 'rack' => 'Rack C-2', 'description' => 'Double strength BP control.'],
                    ['name' => 'Zestril 5mg Tab', 'generic_name' => 'Lisinopril', 'company' => 'AstraZeneca', 'barcode' => '896100400013', 'purchase_price' => 190.00, 'sale_price' => 230.00, 'requires_prescription' => true, 'rack' => 'Rack C-2', 'description' => 'ACE inhibitor.'],
                    ['name' => 'Zestril 10mg Tab', 'generic_name' => 'Lisinopril', 'company' => 'AstraZeneca', 'barcode' => '896100400014', 'purchase_price' => 330.00, 'sale_price' => 390.00, 'requires_prescription' => true, 'rack' => 'Rack C-2', 'description' => 'Double strength Lisinopril.'],
                    ['name' => 'Cardura 2mg Tab', 'generic_name' => 'Doxazosin', 'company' => 'Pfizer', 'barcode' => '896100400015', 'purchase_price' => 150.00, 'sale_price' => 175.00, 'requires_prescription' => true, 'rack' => 'Rack C-3', 'description' => 'For prostate and blood pressure.'],
                    ['name' => 'Angised 0.5mg Tab', 'generic_name' => 'Glyceryl Trinitrate', 'company' => 'GSK', 'barcode' => '896100400016', 'purchase_price' => 35.00, 'sale_price' => 45.00, 'requires_prescription' => false, 'rack' => 'Rack C-1', 'description' => 'Sublingual tablet for angina/heart pain.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Antidiabetic',
                    'description' => 'Sugar and insulin management (ذیابیطس / شوگر)',
                    'color_tag' => 'purple',
                ],
                'medicines' => [
                    ['name' => 'Glucophage 500mg Tab', 'generic_name' => 'Metformin HCl', 'company' => 'Merck', 'barcode' => '896100500001', 'purchase_price' => 50.00, 'sale_price' => 60.00, 'requires_prescription' => true, 'rack' => 'Rack D-1', 'description' => 'Oral hypoglycemic.'],
                    ['name' => 'Glucophage 850mg Tab', 'generic_name' => 'Metformin HCl', 'company' => 'Merck', 'barcode' => '896100500002', 'purchase_price' => 70.00, 'sale_price' => 85.00, 'requires_prescription' => true, 'rack' => 'Rack D-1', 'description' => '850mg metformin.'],
                    ['name' => 'Glucophage 1000mg Tab', 'generic_name' => 'Metformin HCl', 'company' => 'Merck', 'barcode' => '896100500003', 'purchase_price' => 90.00, 'sale_price' => 110.00, 'requires_prescription' => true, 'rack' => 'Rack D-1', 'description' => 'Maximum oral dose metformin.'],
                    ['name' => 'Getryl 1mg Tab', 'generic_name' => 'Glimepiride', 'company' => 'Getz', 'barcode' => '896100500004', 'purchase_price' => 70.00, 'sale_price' => 85.00, 'requires_prescription' => true, 'rack' => 'Rack D-2', 'description' => 'Oral diabetes treatment.'],
                    ['name' => 'Getryl 2mg Tab', 'generic_name' => 'Glimepiride', 'company' => 'Getz', 'barcode' => '896100500005', 'purchase_price' => 120.00, 'sale_price' => 140.00, 'requires_prescription' => true, 'rack' => 'Rack D-2', 'description' => '2mg glimepiride.'],
                    ['name' => 'Getryl 3mg Tab', 'generic_name' => 'Glimepiride', 'company' => 'Getz', 'barcode' => '896100500006', 'purchase_price' => 160.00, 'sale_price' => 190.00, 'requires_prescription' => true, 'rack' => 'Rack D-2', 'description' => '3mg glimepiride.'],
                    ['name' => 'Getryl 4mg Tab', 'generic_name' => 'Glimepiride', 'company' => 'Getz', 'barcode' => '896100500007', 'purchase_price' => 200.00, 'sale_price' => 240.00, 'requires_prescription' => true, 'rack' => 'Rack D-2', 'description' => 'Maximum glimepiride strength.'],
                    ['name' => 'Diamicron MR 30mg Tab', 'generic_name' => 'Gliclazide', 'company' => 'Servier', 'barcode' => '896100500008', 'purchase_price' => 150.00, 'sale_price' => 180.00, 'requires_prescription' => true, 'rack' => 'Rack D-1', 'description' => 'Modified release gliclazide.'],
                    ['name' => 'Diamicron MR 60mg Tab', 'generic_name' => 'Gliclazide', 'company' => 'Servier', 'barcode' => '896100500009', 'purchase_price' => 250.00, 'sale_price' => 295.00, 'requires_prescription' => true, 'rack' => 'Rack D-1', 'description' => 'Double strength modified release.'],
                    ['name' => 'Jardiance 10mg Tab', 'generic_name' => 'Empagliflozin', 'company' => 'Boehringer', 'barcode' => '896100500010', 'purchase_price' => 520.00, 'sale_price' => 600.00, 'requires_prescription' => true, 'rack' => 'Rack D-2', 'description' => 'SGLT2 inhibitor for blood sugar.'],
                    ['name' => 'Jardiance 25mg Tab', 'generic_name' => 'Empagliflozin', 'company' => 'Boehringer', 'barcode' => '896100500011', 'purchase_price' => 840.00, 'sale_price' => 970.00, 'requires_prescription' => true, 'rack' => 'Rack D-2', 'description' => 'Maximum empagliflozin.'],
                    ['name' => 'Januvia 100mg Tab', 'generic_name' => 'Sitagliptin', 'company' => 'MSD', 'barcode' => '896100500012', 'purchase_price' => 650.00, 'sale_price' => 750.00, 'requires_prescription' => true, 'rack' => 'Rack D-3', 'description' => 'DPP-4 inhibitor.'],
                    ['name' => 'Janumet 50/500mg Tab', 'generic_name' => 'Sitagliptin + Metformin', 'company' => 'MSD', 'barcode' => '896100500013', 'purchase_price' => 680.00, 'sale_price' => 790.00, 'requires_prescription' => true, 'rack' => 'Rack D-3', 'description' => 'Combo antidiabetic.'],
                    ['name' => 'Janumet 50/1000mg Tab', 'generic_name' => 'Sitagliptin + Metformin', 'company' => 'MSD', 'barcode' => '896100500014', 'purchase_price' => 920.00, 'sale_price' => 1050.00, 'requires_prescription' => true, 'rack' => 'Rack D-3', 'description' => 'High dose combo.'],
                    ['name' => 'Humulin 70/30 Inj', 'generic_name' => 'Human Insulin 70/30', 'company' => 'Lilly', 'barcode' => '896100500015', 'purchase_price' => 980.00, 'sale_price' => 1100.00, 'requires_prescription' => true, 'rack' => 'Rack Refrigerator', 'description' => 'Biphasic insulin suspension.'],
                    ['name' => 'Mixtard 30/70 Inj', 'generic_name' => 'Human Insulin 30/70', 'company' => 'Novo Nordisk', 'barcode' => '896100500016', 'purchase_price' => 950.00, 'sale_price' => 1080.00, 'requires_prescription' => true, 'rack' => 'Rack Refrigerator', 'description' => 'Standard pre-mixed insulin.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Respiratory & Allergy',
                    'description' => 'Flu, allergy, cough, and asthma (نزلہ، کھانسی اور دمہ)',
                    'color_tag' => 'orange',
                ],
                'medicines' => [
                    ['name' => 'Rigix 10mg Tab', 'generic_name' => 'Cetirizine HCl', 'company' => 'AGP', 'barcode' => '896100600001', 'purchase_price' => 45.00, 'sale_price' => 55.00, 'requires_prescription' => false, 'rack' => 'Rack F-1', 'description' => 'Standard anti-allergy.'],
                    ['name' => 'Rigix Syrup', 'generic_name' => 'Cetirizine HCl', 'company' => 'AGP', 'barcode' => '896100600002', 'purchase_price' => 55.00, 'sale_price' => 70.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Anti-allergy syrup.'],
                    ['name' => 'Fexet 120mg Tab', 'generic_name' => 'Fexofenadine HCl', 'company' => 'Getz', 'barcode' => '896100600003', 'purchase_price' => 110.00, 'sale_price' => 130.00, 'requires_prescription' => false, 'rack' => 'Rack F-2', 'description' => 'Non-drowsy anti-allergy.'],
                    ['name' => 'Fexet 180mg Tab', 'generic_name' => 'Fexofenadine HCl', 'company' => 'Getz', 'barcode' => '896100600004', 'purchase_price' => 180.00, 'sale_price' => 210.00, 'requires_prescription' => false, 'rack' => 'Rack F-2', 'description' => 'Maximum antihistamine relief.'],
                    ['name' => 'Fexet-D Tab', 'generic_name' => 'Fexofenadine + Pseudoephedrine', 'company' => 'Getz', 'barcode' => '896100600005', 'purchase_price' => 190.00, 'sale_price' => 220.00, 'requires_prescription' => true, 'rack' => 'Rack F-2', 'description' => 'For severe nose congestion.'],
                    ['name' => 'Kestine 10mg Tab', 'generic_name' => 'Ebastine', 'company' => 'Pharmatec', 'barcode' => '896100600006', 'purchase_price' => 130.00, 'sale_price' => 155.00, 'requires_prescription' => false, 'rack' => 'Rack F-1', 'description' => 'Long-lasting ebastine.'],
                    ['name' => 'Avil Tab', 'generic_name' => 'Pheniramine Maleate', 'company' => 'Sanofi', 'barcode' => '896100600007', 'purchase_price' => 15.00, 'sale_price' => 20.00, 'requires_prescription' => false, 'rack' => 'Rack F-1', 'description' => 'Sedating allergy relief.'],
                    ['name' => 'Avil Syrup', 'generic_name' => 'Pheniramine Maleate', 'company' => 'Sanofi', 'barcode' => '896100600008', 'purchase_price' => 45.00, 'sale_price' => 55.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Anti-allergy sedative syrup.'],
                    ['name' => 'Zyrtec Tab', 'generic_name' => 'Cetirizine', 'company' => 'GSK', 'barcode' => '896100600009', 'purchase_price' => 120.00, 'sale_price' => 140.00, 'requires_prescription' => false, 'rack' => 'Rack F-1', 'description' => 'Imported brand cetirizine.'],
                    ['name' => 'Arinac Tab', 'generic_name' => 'Ibuprofen + Pseudoephedrine', 'company' => 'Abbott', 'barcode' => '896100600010', 'purchase_price' => 45.00, 'sale_price' => 55.00, 'requires_prescription' => false, 'rack' => 'Rack F-1', 'description' => 'Flu and headache relief.'],
                    ['name' => 'Arinac Forte Tab', 'generic_name' => 'Ibuprofen + Pseudoephedrine', 'company' => 'Abbott', 'barcode' => '896100600011', 'purchase_price' => 80.00, 'sale_price' => 95.00, 'requires_prescription' => false, 'rack' => 'Rack F-1', 'description' => 'High strength flu reliever.'],
                    ['name' => 'Hydryllin Syrup', 'generic_name' => 'Aminophylline + Diphenhydramine', 'company' => 'Searle', 'barcode' => '896100600012', 'purchase_price' => 50.00, 'sale_price' => 62.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'For productive cough.'],
                    ['name' => 'Acefyl Syrup', 'generic_name' => 'Acefylline Piperazine', 'company' => 'Herbion', 'barcode' => '896100600013', 'purchase_price' => 60.00, 'sale_price' => 75.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Bronchodilator syrup for asthma.'],
                    ['name' => 'Sancos Syrup', 'generic_name' => 'Pholcodine', 'company' => 'Sandoz', 'barcode' => '896100600014', 'purchase_price' => 70.00, 'sale_price' => 85.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Dry cough suppressant.'],
                    ['name' => 'Pulmonol Syrup', 'generic_name' => 'Guaifenesin', 'company' => 'Martin Dow', 'barcode' => '896100600015', 'purchase_price' => 65.00, 'sale_price' => 80.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Herbal expectorant.'],
                    ['name' => 'Ventolin 2mg Tab', 'generic_name' => 'Salbutamol', 'company' => 'GSK', 'barcode' => '896100600016', 'purchase_price' => 30.00, 'sale_price' => 38.00, 'requires_prescription' => false, 'rack' => 'Rack F-3', 'description' => 'Airway dilator for asthma.'],
                    ['name' => 'Ventolin Syrup', 'generic_name' => 'Salbutamol', 'company' => 'GSK', 'barcode' => '896100600017', 'purchase_price' => 50.00, 'sale_price' => 60.00, 'requires_prescription' => false, 'rack' => 'Rack Liquids', 'description' => 'Salbutamol syrup.'],
                    ['name' => 'Ventolin Inhaler', 'generic_name' => 'Salbutamol', 'company' => 'GSK', 'barcode' => '896100600018', 'purchase_price' => 280.00, 'sale_price' => 325.00, 'requires_prescription' => false, 'rack' => 'Rack F-3', 'description' => 'Instant asthma rescue inhaler.'],
                    ['name' => 'Singulair 10mg Tab', 'generic_name' => 'Montelukast', 'company' => 'MSD', 'barcode' => '896100600019', 'purchase_price' => 780.00, 'sale_price' => 890.00, 'requires_prescription' => false, 'rack' => 'Rack F-3', 'description' => 'Asthma and allergy controller.'],
                    ['name' => 'Montika 5mg Tab', 'generic_name' => 'Montelukast', 'company' => 'Hilton', 'barcode' => '896100600020', 'purchase_price' => 140.00, 'sale_price' => 170.00, 'requires_prescription' => false, 'rack' => 'Rack F-3', 'description' => 'Chewable tab for children.'],
                    ['name' => 'Montika 10mg Tab', 'generic_name' => 'Montelukast', 'company' => 'Hilton', 'barcode' => '896100600021', 'purchase_price' => 220.00, 'sale_price' => 260.00, 'requires_prescription' => false, 'rack' => 'Rack F-3', 'description' => 'Adult montelukast.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Vitamins & Minerals',
                    'description' => 'Supplements, calcium and multivitamins (وٹامنز اور سپلیمنٹس)',
                    'color_tag' => 'indigo',
                ],
                'medicines' => [
                    ['name' => 'Surbex-Z Tab', 'generic_name' => 'Multivitamins + Zinc', 'company' => 'Abbott', 'barcode' => '896100700001', 'purchase_price' => 210.00, 'sale_price' => 245.00, 'requires_prescription' => false, 'rack' => 'Rack G-1', 'description' => 'Zinc multivitamin.'],
                    ['name' => 'CAC-1000 Plus Tab', 'generic_name' => 'Calcium + Vitamin C', 'company' => 'Sandoz', 'barcode' => '896100700002', 'purchase_price' => 230.00, 'sale_price' => 270.00, 'requires_prescription' => false, 'rack' => 'Rack G-2', 'description' => 'Effervescent calcium tablets.'],
                    ['name' => 'Evion 400mg Cap', 'generic_name' => 'Vitamin E', 'company' => 'Merck', 'barcode' => '896100700003', 'purchase_price' => 90.00, 'sale_price' => 110.00, 'requires_prescription' => false, 'rack' => 'Rack G-1', 'description' => 'Vitamins for skin and nerves.'],
                    ['name' => 'Evion 200mg Cap', 'generic_name' => 'Vitamin E', 'company' => 'Merck', 'barcode' => '896100700004', 'purchase_price' => 60.00, 'sale_price' => 75.00, 'requires_prescription' => false, 'rack' => 'Rack G-1', 'description' => '200mg Vitamin E.'],
                    ['name' => 'Evion 600mg Cap', 'generic_name' => 'Vitamin E', 'company' => 'Merck', 'barcode' => '896100700005', 'purchase_price' => 130.00, 'sale_price' => 150.00, 'requires_prescription' => false, 'rack' => 'Rack G-1', 'description' => '600mg Vitamin E.'],
                    ['name' => 'Neurobion Tab', 'generic_name' => 'Vitamin B-Complex', 'company' => 'Merck', 'barcode' => '896100700006', 'purchase_price' => 180.00, 'sale_price' => 210.00, 'requires_prescription' => false, 'rack' => 'Rack G-1', 'description' => 'For nerve health and recovery.'],
                    ['name' => 'Neurobion Inj', 'generic_name' => 'Vitamin B-Complex', 'company' => 'Merck', 'barcode' => '896100700007', 'purchase_price' => 30.00, 'sale_price' => 35.00, 'requires_prescription' => false, 'rack' => 'Rack G-1', 'description' => 'B-Complex injection.'],
                    ['name' => 'Sangobion Cap', 'generic_name' => 'Iron + B12 + Folic Acid', 'company' => 'Merck', 'barcode' => '896100700008', 'purchase_price' => 110.00, 'sale_price' => 130.00, 'requires_prescription' => false, 'rack' => 'Rack G-2', 'description' => 'Iron supplement for anemia.'],
                    ['name' => 'Theragran-M Tab', 'generic_name' => 'Multivitamins + Minerals', 'company' => 'Abbott', 'barcode' => '896100700009', 'purchase_price' => 190.00, 'sale_price' => 220.00, 'requires_prescription' => false, 'rack' => 'Rack G-2', 'description' => 'Comprehensive multivitamins.'],
                    ['name' => 'Wintogeno Balm', 'generic_name' => 'Wintergreen Oil + Menthol', 'company' => 'Martin Dow', 'barcode' => '896100700010', 'purchase_price' => 80.00, 'sale_price' => 95.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Pain relief balm.'],
                    ['name' => 'Sunny D 200k Cap', 'generic_name' => 'Cholecalciferol (Vitamin D3)', 'company' => 'Sami', 'barcode' => '896100700011', 'purchase_price' => 240.00, 'sale_price' => 280.00, 'requires_prescription' => false, 'rack' => 'Rack G-1', 'description' => 'High strength Vitamin D3.'],
                    ['name' => 'Osteocare Tab', 'generic_name' => 'Calcium + Vitamin D3', 'company' => 'Vitabiotics', 'barcode' => '896100700012', 'purchase_price' => 210.00, 'sale_price' => 250.00, 'requires_prescription' => false, 'rack' => 'Rack G-2', 'description' => 'Calcium booster.'],
                    ['name' => 'Jointfree 500mg Cap', 'generic_name' => 'Glucosamine Sulfate', 'company' => 'Highnoon', 'barcode' => '896100700013', 'purchase_price' => 260.00, 'sale_price' => 300.00, 'requires_prescription' => false, 'rack' => 'Rack G-2', 'description' => 'For joint health.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Neurology & Psych',
                    'description' => 'Sedatives, depression, and epilepsy (دماغی اور اعصابی ادویات)',
                    'color_tag' => 'purple',
                ],
                'medicines' => [
                    ['name' => 'Lexotanil 3mg Tab', 'generic_name' => 'Bromazepam', 'company' => 'Roche', 'barcode' => '896100800001', 'purchase_price' => 190.00, 'sale_price' => 220.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'For anxiety and stress.'],
                    ['name' => 'Xanax 0.25mg Tab', 'generic_name' => 'Alprazolam', 'company' => 'Pfizer', 'barcode' => '896100800002', 'purchase_price' => 70.00, 'sale_price' => 85.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'Low dose alprazolam.'],
                    ['name' => 'Xanax 0.5mg Tab', 'generic_name' => 'Alprazolam', 'company' => 'Pfizer', 'barcode' => '896100800003', 'purchase_price' => 120.00, 'sale_price' => 145.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'For anxiety relief.'],
                    ['name' => 'Epival 250mg Tab', 'generic_name' => 'Sodium Valproate', 'company' => 'Abbott', 'barcode' => '896100800004', 'purchase_price' => 180.00, 'sale_price' => 210.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'Anti-epileptic drug.'],
                    ['name' => 'Epival 500mg Tab', 'generic_name' => 'Sodium Valproate', 'company' => 'Abbott', 'barcode' => '896100800005', 'purchase_price' => 310.00, 'sale_price' => 360.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'Double strength sodium valproate.'],
                    ['name' => 'Epival Chrono 500mg', 'generic_name' => 'Sodium Valproate', 'company' => 'Abbott', 'barcode' => '896100800006', 'purchase_price' => 340.00, 'sale_price' => 395.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'Controlled release anti-epileptic.'],
                    ['name' => 'Rivotril 2mg Tab', 'generic_name' => 'Clonazepam', 'company' => 'Roche', 'barcode' => '896100800007', 'purchase_price' => 140.00, 'sale_price' => 165.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'For sleep disorders/epilepsy.'],
                    ['name' => 'Tegral 200mg Tab', 'generic_name' => 'Carbamazepine', 'company' => 'Novartis', 'barcode' => '896100800008', 'purchase_price' => 90.00, 'sale_price' => 110.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'For nerve pain and seizures.'],
                    ['name' => 'Serc 8mg Tab', 'generic_name' => 'Betahistine', 'company' => 'Abbott', 'barcode' => '896100800009', 'purchase_price' => 150.00, 'sale_price' => 175.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'For dizziness and vertigo.'],
                    ['name' => 'Serc 16mg Tab', 'generic_name' => 'Betahistine', 'company' => 'Abbott', 'barcode' => '896100800010', 'purchase_price' => 260.00, 'sale_price' => 300.00, 'requires_prescription' => true, 'rack' => 'Rack Psych', 'description' => 'High strength Serc.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Dermatologicals',
                    'description' => 'Creams, ointments and skin treatments (جلد اور کریمیں)',
                    'color_tag' => 'pink',
                ],
                'medicines' => [
                    ['name' => 'Betnovate Cream', 'generic_name' => 'Betamethasone Valerate', 'company' => 'GSK', 'barcode' => '896100900001', 'purchase_price' => 70.00, 'sale_price' => 85.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Steroid cream for eczema.'],
                    ['name' => 'Betnovate-N Cream', 'generic_name' => 'Betamethasone + Neomycin', 'company' => 'GSK', 'barcode' => '896100900002', 'purchase_price' => 80.00, 'sale_price' => 95.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Steroid cream with antibiotic.'],
                    ['name' => 'Dermovate Cream', 'generic_name' => 'Clobetasol Propionate', 'company' => 'GSK', 'barcode' => '896100900003', 'purchase_price' => 95.00, 'sale_price' => 110.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Strong anti-itch cream.'],
                    ['name' => 'Polyfax Skin Ointment', 'generic_name' => 'Polymyxin + Bacitracin', 'company' => 'GSK', 'barcode' => '896100900004', 'purchase_price' => 70.00, 'sale_price' => 85.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'First-aid antibiotic ointment.'],
                    ['name' => 'Polyfax Eye Ointment', 'generic_name' => 'Polymyxin + Bacitracin', 'company' => 'GSK', 'barcode' => '896100900005', 'purchase_price' => 45.00, 'sale_price' => 55.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Antibiotic eye ointment.'],
                    ['name' => 'Hydrozole Cream', 'generic_name' => 'Hydrocortisone + Clotrimazole', 'company' => 'Glenmark', 'barcode' => '896100900006', 'purchase_price' => 120.00, 'sale_price' => 140.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Fungal skin infection cream.'],
                    ['name' => 'Fucidin Cream', 'generic_name' => 'Fusidic Acid', 'company' => 'Leo Pharma', 'barcode' => '896100900007', 'purchase_price' => 180.00, 'sale_price' => 210.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'For bacterial skin infections.'],
                    ['name' => 'Somogel', 'generic_name' => 'Lignocaine + Cetalkonium', 'company' => 'Abbott', 'barcode' => '896100900008', 'purchase_price' => 75.00, 'sale_price' => 90.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Oral gel for mouth ulcers.'],
                    ['name' => 'Travocort Cream', 'generic_name' => 'Isoconazole + Diflucortolone', 'company' => 'Bayer', 'barcode' => '896100900009', 'purchase_price' => 220.00, 'sale_price' => 260.00, 'requires_prescription' => false, 'rack' => 'Rack Creams', 'description' => 'Anti-fungal anti-inflammatory cream.'],
                ]
            ],
            [
                'category' => [
                    'name' => 'Gynecology & Hormones',
                    'description' => 'Gynecological medications and hormones (زنانا اور ہارمونز)',
                    'color_tag' => 'pink',
                ],
                'medicines' => [
                    ['name' => 'Primolut-N Tab', 'generic_name' => 'Norethisterone', 'company' => 'Bayer', 'barcode' => '896101000001', 'purchase_price' => 150.00, 'sale_price' => 180.00, 'requires_prescription' => true, 'rack' => 'Rack Gyne', 'description' => 'For hormonal cycle regulation.'],
                    ['name' => 'Duphaston 10mg Tab', 'generic_name' => 'Dydrogesterone', 'company' => 'Abbott', 'barcode' => '896101000002', 'purchase_price' => 540.00, 'sale_price' => 620.00, 'requires_prescription' => true, 'rack' => 'Rack Gyne', 'description' => 'Progesterone therapy.'],
                    ['name' => 'Gravibinan Inj', 'generic_name' => 'Estradiol + Progesterone', 'company' => 'Bayer', 'barcode' => '896101000003', 'purchase_price' => 180.00, 'sale_price' => 210.00, 'requires_prescription' => true, 'rack' => 'Rack Gyne', 'description' => 'Hormone replacement injection.'],
                    ['name' => 'Provera 5mg Tab', 'generic_name' => 'Medroxyprogesterone', 'company' => 'Pfizer', 'barcode' => '896101000004', 'purchase_price' => 120.00, 'sale_price' => 140.00, 'requires_prescription' => true, 'rack' => 'Rack Gyne', 'description' => 'Hormone therapy.'],
                    ['name' => 'Femara 2.5mg Tab', 'generic_name' => 'Letrozole', 'company' => 'Novartis', 'barcode' => '896101000005', 'purchase_price' => 610.00, 'sale_price' => 700.00, 'requires_prescription' => true, 'rack' => 'Rack Gyne', 'description' => 'Infertility treatment.'],
                    ['name' => 'Ovral Tab', 'generic_name' => 'Norgestrel + Ethinyl Estradiol', 'company' => 'Pfizer', 'barcode' => '896101000006', 'purchase_price' => 110.00, 'sale_price' => 130.00, 'requires_prescription' => true, 'rack' => 'Rack Gyne', 'description' => 'Contraceptive pills.'],
                ]
            ],
        ];

        DB::beginTransaction();
        try {
            $medicinesAdded = 0;
            $allMedicines = [];

            foreach ($data as $catData) {
                // Find or create category for this user
                $category = Category::withoutGlobalScopes()
                    ->where('user_id', $userId)
                    ->where('name', $catData['category']['name'])
                    ->first();

                if (!$category) {
                    $category = Category::create([
                        'user_id' => $userId,
                        'name' => $catData['category']['name'],
                        'description' => $catData['category']['description'],
                        'color_tag' => $catData['category']['color_tag'],
                    ]);
                    $this->line("Created Category: {$category->name}");
                } else {
                    $this->line("Found Category: {$category->name}");
                }

                // Add medicines
                foreach ($catData['medicines'] as $medData) {
                    $medicine = Medicine::withoutGlobalScopes()
                        ->where('user_id', $userId)
                        ->where('category_id', $category->id)
                        ->where('name', $medData['name'])
                        ->first();

                    if (!$medicine) {
                        $medicine = Medicine::create([
                            'user_id' => $userId,
                            'category_id' => $category->id,
                            'supplier_id' => $supplier->id,
                            'name' => $medData['name'],
                            'generic_name' => $medData['generic_name'],
                            'company' => $medData['company'],
                            'barcode' => $medData['barcode'],
                            'purchase_price' => (isset($medData['pack_purchase_price']) && $medData['pack_purchase_price'] > 0) ? $medData['purchase_price'] : 0,
                            'sale_price' => (isset($medData['pack_purchase_price']) && $medData['pack_purchase_price'] > 0) ? $medData['sale_price'] : 0,
                            'pack_purchase_price' => $medData['pack_purchase_price'] ?? 0,
                            'pack_sale_price' => $medData['pack_sale_price'] ?? 0,
                            'pack_stock_quantity' => $medData['pack_stock_quantity'] ?? 0,
                            'items_per_pack' => $medData['items_per_pack'] ?? 1,
                            'stock_quantity' => 0,
                            'rack' => $medData['rack'],
                            'requires_prescription' => $medData['requires_prescription'],
                            'description' => $medData['description'],
                        ]);
                        $this->line("  -> Added Medicine: {$medicine->name}");
                    } else {
                        $medicine->update(['stock_quantity' => 0]);
                        $this->line("  -> Already Exists (Stock reset to 0): {$medicine->name}");
                    }
                    
                    $medicinesAdded++;
                    $allMedicines[] = [
                        'category_id' => $category->id,
                        'base_data' => $medData
                    ];
                }
            }
            
            // Generate variations to reach 1000 medicines
            $target = 1000;
            $variantCounter = 1;
            $medIndex = 0;
            $totalBase = count($allMedicines);

            $this->info("Base medicines added. Generating variations to reach {$target}...");

            while ($medicinesAdded < $target) {
                $source = $allMedicines[$medIndex];
                $medData = $source['base_data'];
                
                $variantName = $medData['name'] . " (V" . $variantCounter . ")";
                $variantBarcode = $medData['barcode'] . sprintf("%03d", $variantCounter);
                
                $medicine = Medicine::withoutGlobalScopes()
                    ->where('user_id', $userId)
                    ->where('category_id', $source['category_id'])
                    ->where('name', $variantName)
                    ->first();
                    
                if (!$medicine) {
                    Medicine::create([
                        'user_id' => $userId,
                        'category_id' => $source['category_id'],
                        'supplier_id' => $supplier->id,
                        'name' => $variantName,
                        'generic_name' => $medData['generic_name'],
                        'company' => $medData['company'],
                        'barcode' => $variantBarcode,
                        'purchase_price' => (isset($medData['pack_purchase_price']) && $medData['pack_purchase_price'] > 0) ? $medData['purchase_price'] : 0,
                        'sale_price' => (isset($medData['pack_purchase_price']) && $medData['pack_purchase_price'] > 0) ? $medData['sale_price'] : 0,
                        'pack_purchase_price' => $medData['pack_purchase_price'] ?? 0,
                        'pack_sale_price' => $medData['pack_sale_price'] ?? 0,
                        'pack_stock_quantity' => $medData['pack_stock_quantity'] ?? 0,
                        'items_per_pack' => $medData['items_per_pack'] ?? 1,
                        'stock_quantity' => 0,
                        'rack' => $medData['rack'],
                        'requires_prescription' => $medData['requires_prescription'],
                        'description' => $medData['description'] . ' (Variant)',
                    ]);
                }
                
                $medicinesAdded++;
                $medIndex++;
                if ($medIndex >= $totalBase) {
                    $medIndex = 0;
                    $variantCounter++;
                }
            }

            DB::commit();
            $this->info("Successfully seeded {$target} medicines for User ID {$userId}!");
            return Command::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Failed to seed: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

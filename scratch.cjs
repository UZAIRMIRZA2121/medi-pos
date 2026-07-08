const fs = require('fs');
const vm = require('vm');
const content = fs.readFileSync('public/assets/js/script.js', 'utf16le');
try {
    new vm.Script(content);
    console.log("Syntax OK!");
} catch (e) {
    console.error(e);
}

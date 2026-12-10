const fs=require('fs'),assert=require('assert/strict'),path=require('path');
const files=[...fs.readdirSync('.').filter(f=>f.endsWith('.php')),...fs.readdirSync('includes').filter(f=>f.endsWith('.php')).map(f=>'includes/'+f)];
let count=0;
for(const file of files){
 const source=fs.readFileSync(file,'utf8');
 for(const match of source.matchAll(/<form\b[^>]*>/g)){
  count++;
  assert(/data-form-key="[a-z-]+"/.test(match[0]),file+': missing form source key');
  assert(/data-(?:callback-form|booking-form|site-review|certificate-form)|id="site-(?:callback|booking)-form"/.test(match[0]),file+': no real submission handler');
 }
}
assert(count>=13,'Form inventory unexpectedly incomplete');
console.log('Form coverage: OK ('+count+' forms, explicit source keys, supported handlers; certificate handler separate)');

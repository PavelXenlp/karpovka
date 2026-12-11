const fs=require('fs'),assert=require('assert/strict'),path=require('path');
const files=[...fs.readdirSync('.').filter(f=>f.endsWith('.php')),...fs.readdirSync('includes').filter(f=>f.endsWith('.php')).map(f=>'includes/'+f)];
let count=0;const keys=new Set();
for(const file of files){
 const source=fs.readFileSync(file,'utf8');
 for(const match of source.replace(/<\?php[\s\S]*?\?>/g,'').matchAll(/<form\b[^>]*>/g)){
  count++;
  assert(/data-form-key="[a-z-]+"/.test(match[0]),file+': missing form source key');
  const key=match[0].match(/data-form-key="([a-z-]+)"/)[1];keys.add(key);
  assert(source.includes("karpovka_form_consent('"+key+"')"),file+': missing purpose-specific consent');
  assert(source.includes('karpovka_form_policy_link()'),file+': missing separate policy link');
  assert(/data-(?:callback-form|booking-form|site-review|certificate-form)|id="site-(?:callback|booking)-form"/.test(match[0]),file+': no real submission handler');
 }
}
for(const key of ['accommodation-selection','house-booking','booking-modal','certificate-builder','contacts-callback','site-review','faq-question','feedback','callback-modal'])assert(keys.has(key),'Missing form kind '+key);
for(const file of ['includes/hero.php','includes/site-modals.php','includes/articles-about.php'])assert(fs.readFileSync(file,'utf8').includes("include __DIR__.'/booking-form.php'"),file+': missing shared booking form');
console.log('Form coverage: OK ('+count+' forms, explicit source keys, supported handlers; certificate handler separate)');

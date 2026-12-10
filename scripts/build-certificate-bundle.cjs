const fs=require('node:fs'),path=require('node:path');
const root=path.resolve(__dirname,'..');
const inputs=['assets/js/certificate-artwork.js','assets/js/certificate-builder-source.js'];
const parts=inputs.map(file=>fs.readFileSync(path.join(root,file),'utf8').trim());
const bundle='/* Сборка конструктора сертификатов: node scripts/build-certificate-bundle.cjs. Предпросмотр и PNG используют один canvas. */\n'+parts.join('\n;\n')+'\n';
const target=path.join(root,'assets/js/certificate-builder.js');
if(process.argv.includes('--check')){
 if(fs.readFileSync(target,'utf8').replace(/\r\n/g,'\n')!==bundle.replace(/\r\n/g,'\n'))throw Error('Certificate bundle is outdated');
 console.log('Certificate bundle: OK (renderer, capture and builder in one runtime file)');
}else{fs.writeFileSync(target,bundle);console.log('Built assets/js/certificate-builder.js');}

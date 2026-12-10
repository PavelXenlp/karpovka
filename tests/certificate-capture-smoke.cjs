const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('assets/js/certificate-artwork.js','utf8');
const zlib=require('zlib');
function chunk(type,data){const kind=Buffer.from(type),head=Buffer.alloc(4),crc=Buffer.alloc(4);head.writeUInt32BE(data.length);crc.writeUInt32BE(zlib.crc32(Buffer.concat([kind,data])));return Buffer.concat([head,kind,data,crc]);}
function png(width,height){const header=Buffer.alloc(13);header.writeUInt32BE(width);header.writeUInt32BE(height,4);header[8]=8;header[9]=2;const pixels=Buffer.alloc((width*3+1)*height,255);for(let y=0;y<height;y++)pixels[y*(width*3+1)]=0;const density=Buffer.alloc(9);density.writeUInt32BE(3780);density.writeUInt32BE(3780,4);density[8]=1;return Buffer.concat([Buffer.from('89504e470d0a1a0a','hex'),chunk('IHDR',header),chunk('pHYs',density),chunk('IDAT',zlib.deflateSync(pixels,{level:1})),chunk('IEND',Buffer.alloc(0))]);}
function setup({failImage=false,blobSize=12345}={}){
 const drawn=[],letters=[],created=[],styles=new Map();let encodedFrom;
 class Element {
  constructor(rect,style={},text=''){this.rect=rect;this.computed=style;this.style={setProperty(key,value){this[key]=value}};this.dataset={};this.attrs={};this.children=[];this.childNodes=text?[{nodeType:3,textContent:text,owner:this}]:[];}
  getBoundingClientRect(){return this.dynamicHeight?{...this.rect,height:parseFloat(this.style.height)||this.rect.height}:this.rect;}
  closest(){return this.hidden?this:null;}
  setAttribute(key,value){this.attrs[key]=value;}
 }
 const stage=new Element({left:10,top:20,width:600,height:420},{borderTopLeftRadius:'30px',borderTopWidth:'1px',borderLeftWidth:'1px',borderTopColor:'#c8a46c',backgroundColor:'#123d34'});
 stage.dynamicHeight=true;
 const background=new Element({left:11,top:21,width:598,height:418},{objectFit:'cover',objectPosition:'50% 50%'});background.src='https://example.test/background.webp';
 const logo=new Element({left:36,top:42,width:116,height:46},{objectPosition:'0% 50%'});logo.src='https://example.test/logo.png';
 const card=new Element({left:34,top:96,width:552,height:280},{borderTopLeftRadius:'30px',backgroundColor:'rgba(247,239,223,.81)'});
 card.clientHeight=420;
 const amount=new Element({left:130,top:180,width:260,height:72},{fontSize:'65.125px',fontWeight:'500',fontFamily:'Playfair Display',color:'#895f24'},'25 000 ₽');
 const label=new Element({left:100,top:105,width:300,height:15},{fontSize:'10px',fontWeight:'600',fontFamily:'Inter',color:'#475640',textTransform:'uppercase'},'Подарочный сертификат');
 const recipient=new Element({left:60,top:300,width:500,height:40});recipient.hidden=true;
 const number=new Element({left:390,top:320,width:160,height:25},{fontSize:'16px',fontWeight:'500',fontFamily:'Inter',color:'#895f24'},'№ K-00000819');
 const surface=new Element();card.children=[label,amount];surface.children=[background,logo,card];stage.children=[surface];
 let preview;
 const selectors={'[data-cert-surface]':surface,'[data-cert-preview-image]':background,'.certificate-preview__logo':logo,'.certificate-preview__copy':card,'[data-cert-recipient-block]':recipient,'[data-cert-footer]':recipient};
 stage.querySelector=selector=>selector==='[data-cert-canvas]'?preview:selectors[selector];
 stage.querySelectorAll=()=>[label,amount,number];
 stage.appendChild=canvas=>{preview=canvas};
 const context=()=>({
  font:'',scale(){},beginPath(){},moveTo(){},lineTo(){},quadraticCurveTo(){},closePath(){},save(){},restore(){},clip(){},rect(){},fill(){},fillRect(){},stroke(){},
  createLinearGradient:()=>({addColorStop(){}}),measureText:()=>({fontBoundingBoxAscent:50,fontBoundingBoxDescent:12}),
  drawImage(...args){drawn.push(args)},fillText(text,x,y){letters.push({text,x,y,font:this.font})}
 });
 const document={fonts:{ready:Promise.resolve()},head:{appendChild:style=>styles.set(style.id,style)},getElementById:id=>styles.get(id),
  createElement(tag){
   if(tag==='style')return {};
   const canvas=new Element();canvas.getContext=()=>canvas.ctx;canvas.ctx=context();
   canvas.toBlob=function(done){encodedFrom=this;done(blobSize>8388608?{type:'image/png',size:blobSize}:new Blob([png(this.width,this.height)],{type:'image/png'}))};created.push(canvas);return canvas;
  },createRange(){return {setStart(node,start){this.node=node;this.offset=start},setEnd(){},getBoundingClientRect(){return {left:this.node.owner.rect.left+this.offset*12,top:this.node.owner.rect.top,width:12,height:this.node.owner.rect.height}},detach(){}};}
 };
 const window={CanvasRenderingContext2D:function(){}};
 vm.runInNewContext(source,{window,document,Blob,Promise,Map,WeakMap,Math,Error,parseFloat,setTimeout,clearTimeout,getComputedStyle:element=>({display:'block',fontStyle:'normal',...element.computed}),
  Image:class{constructor(){this.naturalWidth=900;this.naturalHeight=600;}async decode(){if(failImage)throw Error('Image failed');}}
 });
 return {capture:()=>window.karpovkaCaptureCertificate(stage),render:()=>window.karpovkaRenderCertificate(stage),preview:()=>preview,encoded:()=>encodedFrom,drawn,letters,created,stage,background,styles};
}
(async()=>{
 let test=setup();const blob=await test.capture();
 assert.equal(blob.type,'image/png');assert.equal(test.encoded(),test.preview(),'PNG must be encoded from the very canvas displayed to the user');
 assert.equal(test.preview().width,2480);assert.equal(test.preview().height,1748);assert.equal(test.stage.dataset.certCanvasReady,'true');
 const bytes=Buffer.from(await blob.arrayBuffer());assert.equal(bytes.readUInt32BE(16),2480);assert.equal(bytes.readUInt32BE(20),1748);
 let count=0;for(let at=8;at<bytes.length;){const length=bytes.readUInt32BE(at),type=bytes.toString('ascii',at+4,at+8);if(type==='pHYs'){count++;assert.equal(bytes.readUInt32BE(at+8),11811);assert.equal(bytes.readUInt32BE(at+12),11811);assert.equal(bytes[at+16],1);assert.equal(bytes.readUInt32BE(at+17),zlib.crc32(bytes.subarray(at+4,at+17)));}at+=length+12;}assert.equal(count,1,'Old 96 dpi metadata must be replaced');
 assert.equal(test.background.src,'https://example.test/background.webp');
 assert(test.letters.some(item=>item.font.includes(String(65.125*600/840)+'px')),'Fractional font size lost');
 assert(test.letters.some(item=>item.text==='2'&&item.x===120),'DOM character position changed');
 assert(test.letters.some(item=>item.text==='П'));
 assert(test.letters.some(item=>item.text==='№'),'Certificate number must be drawn into the saved PNG');
 const draw=test.drawn[test.drawn.length-1];assert.equal(draw[0],test.created[0],'Preview must receive complete bitmap without re-layout');
 test.stage.rect.width=400;const updated=await test.render();assert.equal(updated,test.preview());assert.equal(updated.width,2480);assert.equal(updated.height,1748);assert.equal(updated.style.width,'400px');
 test.background.src='blob:custom-photo';await test.capture();assert.equal(test.encoded(),test.preview());assert(test.drawn.some(args=>args[0].src==='blob:custom-photo'),'Custom photo not passed to the bitmap');
 test=setup({failImage:true});await assert.rejects(test.capture(),/фон или логотип/);assert.equal(test.preview(),undefined);
 test=setup({blobSize:8388609});await assert.rejects(test.capture(),/PNG сертификата/);
 console.log('Certificate canvas: OK (same canvas for preview/PNG, DOM text positions, fractional fonts, custom/preset image path, resizing, image failure, PNG size limit)');
})().catch(error=>{console.error(error);process.exitCode=1;});

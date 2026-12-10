const {execFileSync}=require('child_process'),vm=require('vm'),assert=require('assert/strict');
const script=execFileSync(process.env.PHP_BINARY||'php',['tests/gazebo-admin-smoke.php','--script'],{encoding:'utf8'});
const handlers={},rows=[],names=['gazebo_details[items][1][gallery][0][img]','gazebo_details[items][1][gallery][4][img]'];
let frame;
const wrap={first(){return this},find(){return {each(fn){names.forEach(name=>fn.call({name}))}}},append(row){rows.push(row);names.push(...row.names)},trigger(){}};
const button={closest(){return {find(){return wrap}}},data(){return 1}};
function $(value){
 if(value===button)return button;
 if(typeof value==='string'&&value.startsWith('<div class="slide-block"'))return {names:[],find(){return this}};
 if(typeof value==='string'&&/^<(input|button)/.test(value))return {attr(key,v){this.name=v;return this},val(){return this},appendTo(row){if(this.name)row.names.push(this.name);return this}};
 return {length:2,each(){},on(event,selector,fn){handlers[selector||event]=fn},find(){return {attr(){return ''}}}};
}
const media=()=>frame={on(name,fn){this[name]=fn},open(){},state(){return {get(){return {each(fn){for(let i=0;i<3;i++)fn({toJSON(){return {url:`https://example.test/${i}.jpg`,alt:'Фото'}}})}}}}}};
vm.runInNewContext(script,{jQuery:fn=>fn($),window:{wp:{media}},wp:{media},console});
handlers['.add-gallery-images'].call(button);frame.select();
assert.equal(rows.length,3);
assert.deepEqual(rows.map(row=>row.names[0]),[5,6,7].map(i=>`gazebo_details[items][1][gallery][${i}][img]`));
console.log('Gazebo selection: OK (all selected images, correct second section, no reused indexes)');

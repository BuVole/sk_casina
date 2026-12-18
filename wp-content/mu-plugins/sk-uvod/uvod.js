(()=>{const root=document.querySelector('#skx');if(!root)return;
const tabs=root.querySelector('.tabs');if(tabs){tabs.hidden=false;const buttons=tabs.querySelectorAll('button');buttons.forEach((b,i)=>b.onclick=()=>{buttons.forEach(el=>el.setAttribute('aria-pressed',el===b?'true':'false'));root.querySelectorAll('article').forEach(el=>el.hidden=i>0&&el.dataset.type!==b.textContent)})}
const slides=root.querySelectorAll('.shortcuts a'),buttons=root.querySelectorAll('.controls button');let i=0;
if(buttons.length){root.querySelector('.controls').hidden=false;function show(n){i=(n+slides.length)%slides.length;slides.forEach((s,j)=>{s.classList.toggle('picked',i===j);s.hidden=i!==j&&matchMedia('(min-width:901px)').matches});root.querySelector('output').textContent=(i+1)+' / '+slides.length}buttons[0].onclick=()=>show(i-1);buttons[1].onclick=()=>show(i+1);matchMedia('(min-width:901px)').addEventListener('change',()=>show(i));show(0)}
})();

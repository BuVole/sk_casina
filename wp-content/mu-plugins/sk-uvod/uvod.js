(()=>{const root=document.querySelector('#skx');if(!root)return;
const tabs=root.querySelector('.tabs');if(tabs){tabs.hidden=false;const buttons=tabs.querySelectorAll('button');buttons.forEach((b,i)=>b.onclick=()=>{buttons.forEach(el=>el.setAttribute('aria-pressed',el===b?'true':'false'));root.querySelectorAll('article').forEach(el=>el.hidden=i>0&&el.dataset.type!==b.textContent)})}
})();

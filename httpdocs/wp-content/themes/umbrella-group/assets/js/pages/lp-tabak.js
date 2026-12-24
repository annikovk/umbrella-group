/* Лендинг «Табачная лицензия»: счётчик, расчёт госпошлины, проверка точки, данные в форму CF7. */
(()=>{
const $=i=>document.getElementById(i),pl=(n,a,b,c)=>n%10==1&&n%100!=11?a:n%10>1&&n%10<5&&(n%100<12||n%100>14)?b:c;
const D=Math.max(0,Math.ceil((Date.parse('2027-03-01T00:00:00+07:00')-Date.now())/864e5));$('d').textContent=D;$('dw').textContent=pl(D,'день','дня','дней');
let n=1,y=1;const up=()=>{$('n').textContent=n;$('g').textContent=(n*y*20000).toLocaleString('ru-RU')+' ₽'};
document.querySelectorAll('[data-s]').forEach(b=>b.onclick=()=>{n=Math.min(99,Math.max(1,n+ +b.dataset.s));up()});
[...$('y').children].forEach(b=>b.onclick=()=>{y=+b.textContent;[...$('y').children].forEach(x=>x.setAttribute('aria-pressed',x===b));up()});
document.querySelector('.qz').onchange=()=>{const c=[...document.querySelectorAll('.qz input:checked')];if(c.length<4)return;const p=c.map(x=>x.value).filter(v=>v!=='0');$('r').hidden=false;$('r').innerHTML=p.length?'<b>Это стоит проверить до подачи:</b><ul>'+p.map(v=>'<li>'+v+'</li>').join('')+'</ul>':'<b>Явных препятствий по ответам не видно.</b> Перед подачей специалист проверит точку и документы.'};
const lp=()=>{const s=(k,v)=>document.querySelectorAll('[name="'+k+'"]').forEach(e=>e.value=v);
s('lp-calc','точек: '+n+', лет: '+y+', госпошлина: '+$('g').textContent);
s('lp-check',[...document.querySelectorAll('.qz .q')].map(q=>{const c=q.querySelector('input:checked');return q.querySelector('legend').textContent+' '+(c?c.nextElementSibling.textContent:'—')}).join(' | '))};
document.addEventListener('click',()=>setTimeout(lp));document.addEventListener('change',lp);lp();
document.addEventListener('wpcf7submit',lp);
document.addEventListener('wpcf7mailsent',()=>{if(window.ym)ym(56560201,'reachGoal','lp_tabak_lead');lp()});
// GTM подменяет номер в шапке; кнопка внизу берёт его оттуда (в .contacts-text её текст стал бы номером)
document.querySelector('[data-call]').addEventListener('click',e=>{const t=document.querySelector('.tel');if(t)e.currentTarget.href=t.href});
})();

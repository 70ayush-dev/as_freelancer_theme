/* AS Freelancer Theme JS - no CDN, progressive enhancement */
(function(){
"use strict";
var root=document.documentElement;
var saved=null; try{saved=localStorage.getItem('asft-theme');}catch(e){}
if(saved){root.setAttribute('data-theme',saved);}
var toggle=document.querySelector('[data-theme-toggle]');
function syncToggle(){ if(toggle){var dark=root.getAttribute('data-theme')==='dark'; toggle.setAttribute('aria-pressed',dark?'true':'false'); toggle.textContent=dark?'\u2600':'\u263E';}}
syncToggle();
if(toggle){toggle.addEventListener('click',function(){var dark=root.getAttribute('data-theme')!=='dark'; root.setAttribute('data-theme',dark?'dark':'light'); try{localStorage.setItem('asft-theme',dark?'dark':'light');}catch(e){} syncToggle();});}
var menuBtn=document.querySelector('[data-menu-toggle]'), nav=document.querySelector('[data-main-nav]');
if(menuBtn&&nav){menuBtn.addEventListener('click',function(){var open=nav.classList.toggle('open'); menuBtn.setAttribute('aria-expanded',open?'true':'false');});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&nav.classList.contains('open')){nav.classList.remove('open');menuBtn.setAttribute('aria-expanded','false');menuBtn.focus();}});}
document.querySelectorAll('[data-faq] button').forEach(function(b){b.addEventListener('click',function(){var p=document.getElementById(b.getAttribute('aria-controls'));var open=b.getAttribute('aria-expanded')==='true';b.setAttribute('aria-expanded',open?'false':'true');if(p)p.hidden=open;});});
document.querySelectorAll('[data-filter]').forEach(function(btn){btn.addEventListener('click',function(){var cat=btn.getAttribute('data-filter');document.querySelectorAll('[data-filter]').forEach(function(x){x.setAttribute('aria-pressed',x===btn?'true':'false');});document.querySelectorAll('[data-cat]').forEach(function(card){card.hidden=cat!=='all'&&card.getAttribute('data-cat')!==cat;});});});
var reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if(!reduce&&window.Lenis){var lenis=new window.Lenis({duration:1.1});function raf(t){lenis.raf(t);requestAnimationFrame(raf);}requestAnimationFrame(raf);}
if(!reduce&&window.gsap){ if(window.ScrollTrigger)gsap.registerPlugin(window.ScrollTrigger);
 gsap.utils.toArray('.reveal').forEach(function(el){gsap.from(el,{y:28,opacity:0,duration:.7,ease:'power2.out',scrollTrigger:window.ScrollTrigger?{trigger:el,start:'top 88%'}:undefined});});
 document.querySelectorAll('[data-count]').forEach(function(el){var end=parseFloat(el.getAttribute('data-count'));var obj={v:0};gsap.to(obj,{v:end,duration:1.4,ease:'power1.out',onUpdate:function(){el.textContent=Math.round(obj.v);}});});
}
})();

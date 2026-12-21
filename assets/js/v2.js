(()=>{'use strict';
const io='IntersectionObserver'in window?new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('visible');io.unobserve(e.target)}}),{threshold:.12}):null;
document.querySelectorAll('.reveal').forEach(el=>{if(io)io.observe(el);else el.classList.add('visible')});
document.querySelectorAll('[data-menu]').forEach(btn=>btn.addEventListener('click',()=>document.body.classList.toggle('menu-open')));
document.querySelectorAll('.hero-media img,.project-image img,.project-detail-media img').forEach(img=>{
 const frame=img.parentElement;if(!frame)return;frame.classList.add('skeleton-media');
 const finish=()=>{frame.classList.remove('is-loading');frame.classList.add(img.naturalWidth>0?'is-loaded':'is-error')};
 if(img.complete){finish();return}
 frame.classList.add('is-loading');img.addEventListener('load',finish,{once:true});img.addEventListener('error',finish,{once:true});
});
})();
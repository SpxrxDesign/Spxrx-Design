(function(){
 'use strict';
 var panel=document.querySelector('[data-privacy-panel]'),returnFocus=null;
 document.querySelectorAll('[data-preferences]').forEach(function(button){button.addEventListener('click',function(){if(!panel)return;returnFocus=button;panel.hidden=false;var first=panel.querySelector('button');if(first)first.focus();});});
 document.querySelectorAll('[data-privacy-close]').forEach(function(button){button.addEventListener('click',function(){panel.hidden=true;if(returnFocus)returnFocus.focus();});});
 // Keep navigation keyboard focus inside the open mobile menu and close after selecting a link.
 var menu=document.getElementById('nav'),toggle=document.querySelector('.nav-toggle');
 if(menu&&toggle){
  menu.addEventListener('click',function(event){if(event.target.closest('a')&&menu.classList.contains('open'))toggle.click();});
  document.addEventListener('keydown',function(event){if(event.key!=='Tab'||!menu.classList.contains('open'))return;
   var items=Array.from(menu.querySelectorAll('a[href],button:not([disabled])')).filter(function(el){return el.getClientRects().length;});items.push(toggle);
   if(!items.includes(document.activeElement)){event.preventDefault();items[0].focus();return;}
   var current=items.indexOf(document.activeElement),next=event.shiftKey?current-1:current+1;
   if(next<0||next>=items.length){event.preventDefault();items[(next+items.length)%items.length].focus();}
  });
 }
 document.querySelectorAll('img').forEach(function(img){img.decoding='async';});
 document.querySelectorAll('[data-confirm]').forEach(function(button){button.addEventListener('click',function(event){if(!window.confirm(button.dataset.confirm))event.preventDefault();});});
})();

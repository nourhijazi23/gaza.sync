function togglePassword(){
  const input=document.getElementById('loginPass');
  const button=document.getElementById('passwordToggle');
  if(!input||!button)return;
  const show=input.type==='password';
  input.type=show?'text':'password';
  button.textContent=show?'إخفاء':'إظهار';
  button.setAttribute('aria-label',show?'إخفاء كلمة المرور':'إظهار كلمة المرور');
}
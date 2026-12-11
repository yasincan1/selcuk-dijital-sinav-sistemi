const message = document.querySelector('#help-message');
document.querySelector('#show-password').addEventListener('click', event => {
 const password = document.querySelector('#password'), visible = password.type === 'password';
 password.type = visible ? 'text' : 'password';
 event.currentTarget.textContent = visible ? 'Gizle' : 'Göster';
 event.currentTarget.setAttribute('aria-label',visible ? 'Şifreyi gizle' : 'Şifreyi göster');
 event.currentTarget.setAttribute('aria-pressed',String(visible));
});
function help() {message.textContent = 'Hesabınıza erişemiyorsanız bölüm başkanlığınızla iletişime geçin. Yetkili yönetici şifrenizi sıfırlayabilir.';message.hidden = false;}
document.querySelector('#forgot').addEventListener('click',help);
document.querySelector('#help').addEventListener('click',help);
document.querySelector('#privacy').addEventListener('click', () => {message.textContent='Giriş bilgileriniz hesap doğrulaması için kullanılır. Şifreler veritabanında hash olarak saklanır; oturum bilgisi çerezde tutulur.';message.hidden=false;message.scrollIntoView({behavior:'smooth',block:'nearest'});});

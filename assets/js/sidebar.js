$(document).ready(function () {
    var trigger = $('.hamburger'),
        overlay = $('.overlay'),
       isClosed = false;
  
      trigger.click(function () {
        hamburger_cross();      
      });
  
      function hamburger_cross() {
  
        if (isClosed == true) {          
          overlay.hide();
          trigger.removeClass('is-open');
          trigger.addClass('is-closed');
          isClosed = false;
        } else {   
          overlay.show();
          trigger.removeClass('is-closed');
          trigger.addClass('is-open');
          isClosed = true;
        }
    }
    
    $('[data-toggle="offcanvas"]').click(function () {
          $('#wrapper').toggleClass('toggled');
    });
  });

// Convierte una fecha ISO (YYYY-MM-DD o YYYY-MM-DD HH:MM:SS) al formato mexicano DD/MM/YYYY para mostrarla en pantalla.
// Los inputs type="date" y los datos enviados al backend deben seguir usando el formato ISO original.
function formatFechaMX(fecha) {
    if (!fecha) return '';
    var partes = String(fecha).substring(0, 10).split('-');
    if (partes.length !== 3) return fecha;
    return partes[2] + '/' + partes[1] + '/' + partes[0];
}

// Alterna un input type="password" a texto plano y viceversa, cambiando también el ícono del ojo.
// Compartida por todas las vistas con campos de contraseña (cuenta, perfil, usuarios).
function togglePass(id) {
    var inp = document.getElementById(id);
    var ico = document.getElementById('eye-' + id);
    if (inp.type === 'password') { inp.type = 'text'; ico.classList.replace('fa-eye', 'fa-eye-slash'); }
    else { inp.type = 'password'; ico.classList.replace('fa-eye-slash', 'fa-eye'); }
}
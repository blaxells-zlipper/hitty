import { Config } from "../../app/configs/config.js";
import { CompNotification } from "../../assets/comp/notification/comp-notification.js";
import { Password } from "./popup/password.js?v=2";
import { CompPopup } from "../../assets/comp/popup/comp-popup.js";

export class HityAuth {
  constructor() {
    this.currentTab = 'login';
    this.showcaseIndex = 0;
    this.showcaseTimer = null;
    this.avatarDebounceTimer = null;

    this.scenes = [
      {
        tag: "Biomas & Exploración",
        title: "Explora 15 Biomas Continentales",
        desc: "Descubre castillos, granjas, cementerios y aldeas entre bosques, montañas y marismas. Un continente vivo de 3200×1600 casillas.",
        image: "/assets/img/showcase/showcase-biomes.png"
      },
      {
        tag: "Enemigos",
        title: "Enemigos del continente",
        desc: "Encuentra criaturas que defienden sus territorios.",
        image: "/assets/img/showcase/showcase-enemies.png"
      },
      {
        tag: "Poderes",
        title: "Poderes y habilidades",
        desc: "Prepara tus poderes y combínalos según el enemigo.",
        image: "/assets/img/showcase/showcase-powers.png"
      },
      {
        tag: "Jefes",
        title: "Jefes del continente",
        desc: "Esquiva sus ataques y aprovecha las aperturas para contraatacar.",
        image: "/assets/img/showcase/showcase-bosses.png"
      },
      {
        tag: "Ropa",
        title: "Viste a tu personaje",
        desc: "Prueba prendas y comparte tu vestuario entre el MMO y las salas.",
        image: "/assets/img/showcase/showcase-wardrobe.png"
      }
    ];

    this.init();
  }

  init() {
    this.initTabs();
    this.initShowcase();
    this.initAvatarPreview();
    this.initWelcomeSlideshow();
    this.initTheme();
    this.initForms();
    this.checkUrlTab();
  }

  checkUrlTab() {
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab') || urlParams.get('mode');
    if (tab === 'register' || window.location.pathname.includes('register')) {
      this.switchTab('register');
    } else {
      this.switchTab('login');
    }
  }

  initTabs() {
    $('#tabLoginBtn').on('click', () => this.switchTab('login'));
    $('#tabRegisterBtn').on('click', () => this.switchTab('register'));
    $('.switchRegisterLink').on('click', () => this.switchTab('register'));
    $('.switchLoginLink').on('click', () => this.switchTab('login'));
  }

  switchTab(tab) {
    this.currentTab = tab;
    $('#authPanelTitle').text(tab === 'login' ? 'Tu aventura continúa' : 'Escribe tu historia');
    $('#tabLoginBtn').attr('aria-selected', String(tab === 'login'));
    $('#tabRegisterBtn').attr('aria-selected', String(tab === 'register'));
    this.hideAlert();

    if (tab === 'login') {
      $('#tabLoginBtn').addClass('active');
      $('#tabRegisterBtn').removeClass('active');
      $('#registerPanel').removeClass('active');
      $('#loginPanel').addClass('active');

      try {
        window.history.replaceState({}, '', '/');
      } catch (e) {}
    } else {
      $('#tabRegisterBtn').addClass('active');
      $('#tabLoginBtn').removeClass('active');
      $('#loginPanel').removeClass('active');
      $('#registerPanel').addClass('active');

      try {
        window.history.replaceState({}, '', '/?tab=register');
      } catch (e) {}
    }
  }

  showAlert(msg, isSuccess = false) {
    const box = $('#authAlertBox');
    box.removeClass('error success').addClass(isSuccess ? 'success' : 'error').text(msg).fadeIn(200);
  }

  hideAlert() {
    $('#authAlertBox').hide().text('');
  }

  initAvatarPreview() {
    const avatar = document.getElementById('loginAvatar');
    let defaultImage = avatar.style.backgroundImage;
    let version = 0;
    let pending;
    // Head-only images can still include empty padding. Fit the opaque head,
    // including hats, to the field rather than moving a 64px bitmap downwards.
    const headImage = (url) => new Promise((resolve, reject) => {
      const image = new Image();
      image.crossOrigin = 'anonymous';
      image.onload = () => {
        if (image.naturalWidth <= 1) { reject(new Error('Empty avatar')); return; }
        try {
          const canvas = document.createElement('canvas');
          canvas.width = image.naturalWidth; canvas.height = image.naturalHeight;
          const context = canvas.getContext('2d'); context.drawImage(image, 0, 0);
          const pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
          let left = canvas.width, top = canvas.height, right = -1, bottom = -1;
          for (let y = 0; y < canvas.height; y++) for (let x = 0; x < canvas.width; x++) {
            if (pixels[(y * canvas.width + x) * 4 + 3]) {
              left = Math.min(left, x); top = Math.min(top, y);
              right = Math.max(right, x); bottom = Math.max(bottom, y);
            }
          }
          if (right < left) { reject(new Error('Empty avatar')); return; }
          const cropped = document.createElement('canvas');
          cropped.width = right-left+3; cropped.height = bottom-top+3;
          cropped.getContext('2d').drawImage(image, left, top, right-left+1, bottom-top+1,
            1, 1, right-left+1, bottom-top+1);
          resolve(`url("${cropped.toDataURL()}")`);
        } catch (_) { resolve(`url("${image.src}")`); }
      };
      image.onerror = reject;
      image.src = url;
    });
    const reset = () => {
      avatar.style.backgroundImage = defaultImage;
      avatar.style.backgroundSize = 'contain';
      avatar.setAttribute('aria-label', 'Avatar predeterminado');
    };
    headImage(defaultImage.slice(4, -1).replace(/^['"]|['"]$/g, '')).then(background => {
      defaultImage = background;
      if (avatar.getAttribute('aria-label') === 'Avatar predeterminado') reset();
    }).catch(() => {});
    $('#loginUsername').on('input', (event) => {
      const value = event.target.value.trim();
      const current = ++version;
      clearTimeout(this.avatarDebounceTimer);
      pending?.abort();
      reset();
      if (!/^[a-zA-Z0-9_\-.]{3,15}$/.test(value)) return;
      this.avatarDebounceTimer = setTimeout(async () => {
        pending = new AbortController();
        try {
          const response = await fetch(`/website/index/action/AvatarPreview.php?username=${encodeURIComponent(value)}`, { signal: pending.signal });
          if (!response.ok) return;
          const data = await response.json();
          if (current !== version || !data.found || !data.image) return;
          const cropped = await headImage(data.image).catch(() => null);
          const background = cropped || `url("${data.image}")`;
          if (current !== version) return;
          avatar.style.backgroundImage = background;
          avatar.style.backgroundSize = cropped ? 'contain' : '56px 56px';
          avatar.setAttribute('aria-label', `Avatar de ${value}`);
        } catch (_) { /* Keep the default head if the lookup is unavailable. */ }
      }, 350);
    });
    $('#forgotPasswordLink').on('click', () => {
      const popup = CompPopup.create(`${Config.url}/website/index/popup/password.php`, "32_warn_blue", "¿Olvidaste tu contraseña?", 'auto', 580, 'passwordLost');
      if (!popup) return;
      popup.find('.popupHeadIcon img').attr('src', '/assets/img/auth/password.svg');
      const dialog = popup.find('.popup');
      dialog.attr({role: 'dialog', 'aria-modal': 'true', 'aria-label': 'Recuperar acceso a Hitty'});
      const close = popup.find('.popupHeadClose');
      close.attr({role: 'button', tabindex: '0', 'aria-label': 'Cerrar recuperación'});
      close.on('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); close.click(); } });
      const dismiss = () => { CompPopup.remove(popup); document.getElementById('forgotPasswordLink').focus(); };
      close.on('click', () => document.getElementById('forgotPasswordLink').focus());
      popup.on('keydown', event => {
        if (event.key === 'Escape') dismiss();
        if (event.key !== 'Tab') return;
        const controls = dialog.find('input,button,[tabindex="0"]').toArray().filter(el => !el.disabled);
        const first = controls[0], last = controls.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      });
      popup.onload = () => { new Password(popup.find('.password')); popup.find('.email').trigger('focus'); };
    });
  }

  initWelcomeSlideshow() {
    const phrases = ['Tu próxima aventura empieza aquí.', 'Un mundo por explorar, a tu manera.', 'Crea tu historia junto a tus amigos.', 'Vuelve a Hitty. Tu mundo te espera.'];
    const text = document.getElementById('authWelcomeText');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let index = 0;
    setInterval(() => {
      if (document.hidden) return;
      text.classList.add('is-fading');
      setTimeout(() => {
        index = (index + 1) % phrases.length;
        text.textContent = phrases[index];
        text.classList.remove('is-fading');
      }, reduced ? 0 : 320);
    }, 5200);
  }

  initTheme() {
    const refresh = () => {
      const dark = document.documentElement.classList.contains('black');
      $('#authThemeLabel').text(dark ? 'Modo claro' : 'Modo oscuro');
      $('#authThemeIcon').attr('src', `/assets/img/auth/${dark ? 'sun' : 'moon'}.svg`);
      $('#authThemeToggle').attr('aria-label', `Activar modo ${dark ? 'claro' : 'oscuro'}`);
    };
    $('#authThemeToggle').on('click', () => {
      const dark = !document.documentElement.classList.contains('black');
      document.documentElement.classList.toggle('black', dark);
      document.documentElement.classList.toggle('white', !dark);
      try { localStorage.setItem('hity-auth-theme', dark ? 'dark' : 'light'); } catch (_) {}
      refresh();
    });
    refresh();
  }

  initShowcase() {
    const self = this;
    $('.hitySceneThumbBtn').on('click', function () {
      const idx = parseInt($(this).data('scene-index'), 10);
      self.showScene(idx);
      self.restartTimer();
    });

    $('.hitySceneDisplay').hover(
      () => clearInterval(this.showcaseTimer),
      () => this.startTimer()
    );

    this.showScene(0);
    this.startTimer();
  }

  showScene(index) {
    if (index < 0 || index >= this.scenes.length) return;
    this.showcaseIndex = index;
    const scene = this.scenes[index];

    $('.hitySceneThumbBtn').removeClass('active');
    $(`.hitySceneThumbBtn[data-scene-index="${index}"]`).addClass('active');

    const img = $('#sceneImage');
    img.css('opacity', '0.2');

    setTimeout(() => {
      img.attr('src', scene.image);
      $('#sceneTag').text(scene.tag);
      $('#sceneTitle').text(scene.title);
      $('#sceneDesc').text(scene.desc);
      img.css('opacity', '1');
    }, 150);
  }

  startTimer() {
    clearInterval(this.showcaseTimer);
    this.showcaseTimer = setInterval(() => {
      const nextIdx = (this.showcaseIndex + 1) % this.scenes.length;
      this.showScene(nextIdx);
    }, 6500);
  }

  restartTimer() {
    this.startTimer();
  }

  initForms() {
    // Login Submission
    $('#btnLoginAction').on('click', (e) => {
      e.preventDefault();
      this.submitLogin();
    });

    $('#loginPassword, #loginUsername').on('keypress', (e) => {
      if (e.which === 13) {
        e.preventDefault();
        this.submitLogin();
      }
    });

    // Register Submission
    $('#btnRegisterAction').on('click', (e) => {
      e.preventDefault();
      this.submitRegister();
    });

    $('#registerRepassword').on('keypress', (e) => {
      if (e.which === 13) {
        e.preventDefault();
        this.submitRegister();
      }
    });
  }

  submitLogin() {
    const username = $('#loginUsername').val().trim();
    const password = $('#loginPassword').val();

    if (!username || !password) {
      this.showAlert('Por favor ingresa tu nombre de usuario y contraseña.');
      return;
    }

    const btn = $('#btnLoginAction');
    const originalText = btn.html();
    btn.addClass('hityBtnLoading').html('<span>Entrando al mundo…</span>');
    this.hideAlert();

    $.ajax({
      type: "POST",
      url: `${Config.url}/website/index/action/ActionLogin.php`,
      data: { username, password },
      dataType: "json",
      success: (json) => {
        btn.removeClass('hityBtnLoading').html(originalText);
        if (json.success) {
          this.showAlert('¡Bienvenido! Entrando al reino...', true);
          setTimeout(() => {
            window.location.href = json.requires2fa ? '/auth' : '/world';
          }, 400);
        } else {
          this.showAlert(json.response || 'Credenciales incorrectas.');
        }
      },
      error: () => {
        btn.removeClass('hityBtnLoading').html(originalText);
        this.showAlert('Error al conectar con el servidor.');
      }
    });
  }

  submitRegister() {
    const username = $('#registerUsername').val().trim();
    const password = $('#registerPassword').val();
    const repassword = $('#registerRepassword').val();
    const gender = 'M';
    const cguAccepted = $('#registerCgu').is(':checked');

    if (!username) {
      this.showAlert('Por favor ingresa un nombre para tu personaje.');
      return;
    }

    if (username.length < 3 || username.length > 15) {
      this.showAlert('El nombre de usuario debe tener entre 3 y 15 caracteres.');
      return;
    }

    if (!/^[a-zA-Z0-9_\-\.]+$/.test(username)) {
      this.showAlert('El nombre solo puede contener letras, números y guiones.');
      return;
    }

    if (password.includes('\0') || new TextEncoder().encode(password).length > 72) {
      this.showAlert('La contraseña no puede superar 72 bytes ni contener caracteres nulos.');
      return;
    }

    if ((password.match(/\p{Ll}/gu) || []).length < 5) {
      this.showAlert('Usa al menos cinco letras minúsculas en la contraseña.');
      return;
    }

    if (password !== repassword) {
      this.showAlert('Las contraseñas no coinciden.');
      return;
    }

    if (!cguAccepted) {
      this.showAlert('Debes aceptar los términos y condiciones para continuar.');
      return;
    }

    const btn = $('#btnRegisterAction');
    if (btn.prop('disabled')) return;
    const originalText = btn.html();
    btn.prop('disabled', true).addClass('hityBtnLoading').html('<span>Creando personaje…</span>');
    this.hideAlert();

    fetch('/website/register/action/ActionRegister.php', {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body: new URLSearchParams({ username, password, repassword, gender, cgu: 'on' })
    })
      .then(async (res) => {
        if (res.headers.get('Content-Type')?.includes('application/json')) return res.json();
        if (res.status === 429) return { response: 'Espera un momento antes de volver a intentar el registro.' };
        throw new Error('Respuesta de registro inválida');
      })
      .then((data) => {
        if (data.success) {
          this.showAlert('¡Personaje creado con éxito! Iniciando sesión...', true);
          setTimeout(() => {
            window.location.href = '/world';
          }, 800);
        } else {
          btn.prop('disabled', false).removeClass('hityBtnLoading').html(originalText);
          this.showAlert(data.response || 'No se pudo completar el registro.');
        }
      })
      .catch(() => {
        btn.prop('disabled', false).removeClass('hityBtnLoading').html(originalText);
        this.showAlert('No pudimos conectar con el registro. Comprueba la conexión e inténtalo de nuevo.');
      });
  }
}

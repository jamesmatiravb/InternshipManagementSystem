(() => {
  const roles = [...document.querySelectorAll('.role-option')];
  const password = document.querySelector('#password');
  const reveal = document.querySelector('.show-password');
  const message = document.querySelector('#form-message');
  const roleInput = document.querySelector('#selected-role');
  let selectedRole = 'intern';

  roles.forEach((button) => button.addEventListener('click', () => {
    selectedRole = button.dataset.role;
    roleInput.value = selectedRole;
    roles.forEach((item) => {
      const selected = item === button;
      item.classList.toggle('is-selected', selected);
      item.setAttribute('aria-pressed', String(selected));
    });
    message.textContent = '';
  }));

  reveal.addEventListener('click', () => {
    const showing = password.type === 'password';
    password.type = showing ? 'text' : 'password';
    reveal.setAttribute('aria-pressed', String(showing));
    reveal.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
  });

  document.querySelector('#forgot-button').addEventListener('click', () => {
    message.textContent = 'Password recovery is not connected yet. Please contact your administrator.';
  });

  document.querySelector('#login-form').addEventListener('submit', () => {
    roleInput.value = selectedRole;
  });
})();

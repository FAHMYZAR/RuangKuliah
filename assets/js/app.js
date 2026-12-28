document.addEventListener('DOMContentLoaded', () => {
  const navbar = document.getElementById('mainNav');
  const navLinks = document.querySelectorAll('.navbar-nav .nav-link');

  const sections = ['home', 'mata-kuliah', 'dosen']
    .map((id) => document.getElementById(id))
    .filter(Boolean);

  const setActiveSection = (id) => {
    navLinks.forEach((link) => {
      link.classList.toggle('active', link.getAttribute('href') === `#${id}`);
    });
  };

  const updateActiveSection = () => {
    if (!sections.length) return;

    const atPageBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
    if (atPageBottom) {
      setActiveSection(sections[sections.length - 1].id);
      return;
    }

    const offset = navbar.offsetHeight + 80;
    let current = sections[0].id;
    sections.forEach((section) => {
      if (section.getBoundingClientRect().top <= offset) {
        current = section.id;
      }
    });
    setActiveSection(current);
  };

  const updateNavbar = () => {
    navbar.classList.toggle('scrolled', window.scrollY > 20);
    updateActiveSection();
  };

  window.addEventListener('scroll', updateNavbar, { passive: true });
  window.addEventListener('resize', updateActiveSection, { passive: true });
  updateNavbar();

  navLinks.forEach((link) => {
    link.addEventListener('click', () => {
      navLinks.forEach((item) => item.classList.remove('active'));
      link.classList.add('active');
    });
  });

  const courseModal = document.getElementById('courseModal');
  if (courseModal) {
    courseModal.addEventListener('show.bs.modal', (event) => {
      const button = event.relatedTarget;
      document.getElementById('courseModalLabel').textContent = button.dataset.name;
      document.getElementById('modalCode').textContent = button.dataset.code;
      document.getElementById('modalSks').textContent = button.dataset.sks + ' SKS';
      document.getElementById('modalLecturer').textContent = 'Dosen pengampu: ' + button.dataset.lecturer;
      document.getElementById('modalDescription').textContent = button.dataset.description;
    });
  }
});

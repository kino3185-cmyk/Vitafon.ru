<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1" name="viewport"/>
<meta content="IE=edge" http-equiv="X-UA-Compatible"/>
<script>
    (function () {
      var saved;
      try { saved = localStorage.getItem('imm-theme'); } catch (e) {}
      // Default to light; only use dark when the visitor previously chose it.
      var dark = saved === 'dark';
      document.documentElement.dataset.theme = dark ? 'dark' : 'light';
      document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
    })();
  </script>

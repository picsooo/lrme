/* Charge les contenus gérés dans l'espace d'administration (sans effet sur un hébergement statique). */
(function () {
  var f = location.pathname.split('/').pop() || 'index.html', q = new URLSearchParams(location.search), u = 'wm-api/content.php';
  if (f === 'article.html') u += '?post=' + encodeURIComponent(q.get('a') || '');
  else if (f === 'page.html') u += '?page=' + encodeURIComponent(q.get('p') || '');
  document.write('<script src="' + u + '"><\/script>');
})();


(function(){
  function initBook(root) {
    var book = root.querySelector('.book');
    if (!book) return;
    var pages = Array.prototype.slice.call(book.querySelectorAll('.page'));
    if (!pages.length) return;
    pages.forEach(function(p, i){ p.style.zIndex = (pages.length - i).toString(); });
    var current = 0;
    function turnNext(){ if (current < pages.length) { pages[current].classList.add('turned'); current++; } }
    function turnPrev(){ if (current > 0) { current--; pages[current].classList.remove('turned'); } }
    var prevBtn = root.querySelector('[data-action="prev"]');
    var nextBtn = root.querySelector('[data-action="next"]');
    if (prevBtn) prevBtn.addEventListener('click', turnPrev);
    if (nextBtn) nextBtn.addEventListener('click', turnNext);
  }
  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.flipbook-root').forEach(initBook);
  });
})();

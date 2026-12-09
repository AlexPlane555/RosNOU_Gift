document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('.search');
    const searchForm = document.createElement('form');
    
    searchForm.method = 'GET';
    searchForm.action = 'search_results.php';
    searchForm.style.display = 'none';
    
    const searchInputClone = searchInput.cloneNode(true);
    searchForm.appendChild(searchInputClone);
    
    document.body.appendChild(searchForm);

    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            performSearch();
        }
    });

    searchInput.addEventListener('blur', function(e) {

    });
    
    function performSearch() {
        const query = searchInput.value.trim();
        if (query) {
            saveSearchHistory(query);

            window.location.href = `search_results.php?q=${encodeURIComponent(query)}`;
        } else {
            window.location.href = 'search_results.php';
        }
    }
    
    function saveSearchHistory(query) {
        try {
            let history = JSON.parse(localStorage.getItem('searchHistory') || '[]');
            history = history.filter(item => item !== query);
            history.unshift(query);
            history = history.slice(0, 10);
            localStorage.setItem('searchHistory', JSON.stringify(history));
        } catch (e) {
            console.error('Ошибка сохранения истории поиска:', e);
        }
    }

    searchInput.addEventListener('input', function(e) {
        showSearchSuggestions(this.value);
    });
    
    function showSearchSuggestions(query) {
        if (query.length < 2) return;
        
    }
});
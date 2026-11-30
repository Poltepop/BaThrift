document.addEventListener('DOMContentLoaded', function () {
    var textarea = document.getElementById('lb-reason-input');
    var counter = document.getElementById('lb-char-count');

    function updateCount() {
        if (textarea && counter) {
            counter.textContent = textarea.value.length + ' / 1400';
        }
    }

    if (textarea) {
        updateCount();
        textarea.addEventListener('input', updateCount);
    }
});

// Vor dem Löschen nachfragen
document.querySelectorAll('.loesch-formular').forEach(formular => {
    formular.addEventListener('submit', event => {
        if (!confirm('Diesen Datensatz wirklich löschen?')) event.preventDefault();
    });
});

// Tabelle beim Tippen filtern
const suche = document.querySelector('#suche');
suche?.addEventListener('input', () => {
    const begriff = suche.value.toLowerCase();
    document.querySelectorAll('tbody tr').forEach(zeile => {
        zeile.hidden = !zeile.textContent.toLowerCase().includes(begriff);
    });
});

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.table-responsive table').forEach(table => {
    const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.innerText);
    table.querySelectorAll('tbody tr').forEach(row => {
        row.querySelectorAll('td').forEach((td, idx) => {
            if (headers[idx]) td.setAttribute('data-label', headers[idx]);
        });
    });
});
</script>
</body>
</html>
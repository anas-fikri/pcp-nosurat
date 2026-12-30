@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const parentLevel = { department: 'division', sub_department: 'department' };
    const organization = document.getElementById('organization_id');
    const level = document.getElementById('level');
    const parent = document.getElementById('parent_id');
    const options = Array.from(parent.options);

    function filterParents() {
        const wanted = parentLevel[level.value];
        const selected = parent.value;
        // Opsi dikeluarkan dari DOM karena sebagian browser mengabaikan option yang disembunyikan.
        parent.replaceChildren(...options.filter(o => !o.value || (o.dataset.level === wanted && o.dataset.org === organization.value)));
        parent.value = selected;
        if (parent.selectedIndex < 0) parent.value = '';
        parent.required = Boolean(wanted);
        document.getElementById('parent-field').hidden = !wanted;
    }

    organization.addEventListener('change', filterParents);
    level.addEventListener('change', filterParents);
    filterParents();
});
</script>
@endsection

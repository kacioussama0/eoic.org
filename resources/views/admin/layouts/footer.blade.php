        <footer class="admin-footer">{{__('forms.all-right-reserved-by')}} {{$settings?->display_name()}}</footer>
    </div>
</div>

<dialog class="confirm" id="confirm" aria-labelledby="confirm-title">
    <form method="dialog">
        <h2 id="confirm-title">{{__('admin.sure')}}</h2>
        <p class="confirm__name" dir="auto" data-name></p>
        <p data-note></p>
        <div>
            <button class="btn btn-danger" value="yes" data-action></button>
            <button class="btn btn-outline-secondary" value="no" autofocus>{{__('admin.cancel')}}</button>
        </div>
    </form>
</dialog>

@livewireScripts
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Forms with data-confirm ask first, naming what they are about to change.
    document.addEventListener('submit', event => {
        const form = event.target, dialog = document.getElementById('confirm');
        if (!form.matches('[data-confirm]')) return;
        event.preventDefault();
        dialog.querySelector('[data-name]').textContent = form.dataset.confirm;
        dialog.querySelector('[data-note]').textContent = form.dataset.note;
        dialog.querySelector('[data-action]').textContent = form.dataset.action;
        dialog.returnValue = 'no';
        dialog.onclose = () => dialog.returnValue === 'yes' && form.submit();
        dialog.showModal();
    });
</script>
@yield('scripts')

</body>
</html>

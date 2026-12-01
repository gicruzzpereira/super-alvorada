{
  const form = document.querySelector('[data-checklist-form]');
  const complete = form?.querySelector('[data-complete]');
  if (complete) {
    const rows = [...form.querySelectorAll('[data-check-row]')];
    const weightLabel = form.querySelector('[data-summary-weight]');
    const progress = document.getElementById('checklist-progresso');
    const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL', signDisplay: 'exceptZero' });
    const update = () => {
      let checked = 0;
      let weight = 0;
      let substitutions = 0;
      for (const row of rows) {
        const marked = row.querySelector('[data-checked]').checked;
        const replacement = Number(row.querySelector('[data-substitute]').value);
        const missing = row.querySelector('[data-missing]').checked;
        const quantity = Number(row.querySelector('[data-quantity]').value);
        if (marked) checked++;
        if (replacement && (replacement !== Number(row.dataset.approvedSubstitute) || quantity !== Number(row.dataset.savedQty))) substitutions++;
        if (marked && !missing && !replacement && row.dataset.unit === 'KG') {
          weight += (quantity - Number(row.dataset.originalQty)) * Number(row.dataset.originalPrice);
        }
      }
      progress.value = checked;
      document.querySelector('[data-checklist-caption]').textContent = `${checked} de ${rows.length} itens conferidos`;
      form.querySelector('[data-summary-checked]').textContent = `${checked}/${rows.length}`;
      form.querySelector('[data-summary-substitutes]').textContent = substitutions;
      weightLabel.textContent = money.format(Math.round(weight * 100) / 100);
      complete.disabled = !rows.length || checked !== rows.length;
    };
    form.addEventListener('input', update);
    update();
  }
}

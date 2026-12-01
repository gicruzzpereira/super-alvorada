const agenda = document.querySelector('[data-admin-agenda]');
const calendar = agenda.querySelector('.admin-calendar');
const monthLabel = agenda.querySelector('[data-agenda-month]');
const calendarDays = agenda.querySelector('[data-agenda-days]');
const ordersList = agenda.querySelector('[data-agenda-orders]');
const deliveries = JSON.parse(agenda.querySelector('[data-agenda-data]').textContent);
const monthFormat = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric', timeZone: 'UTC' });
const dayFormat = new Intl.DateTimeFormat('pt-BR', { day: 'numeric', month: 'long', timeZone: 'UTC' });
const asDate = key => new Date(key + 'T00:00:00Z');
let selectedDay = agenda.dataset.today;
const visibleMonth = asDate(selectedDay.slice(0, 7) + '-01');

function showDeliveries() {
  const orders = deliveries[selectedDay] ?? [];
  const note = document.createElement('p');
  const date = dayFormat.format(asDate(selectedDay));
  note.textContent = orders.length ? `${date} · ${orders.length} entrega(s)` : `${date} · nenhuma entrega agendada`;
  ordersList.replaceChildren(note);
  if (!orders.length) return;
  const list = document.createElement('ul');
  for (const order of orders) {
    const row = document.createElement('li');
    const link = document.createElement('a');
    link.href = (agenda.dataset.orderPrefix || '#admin-pedido-') + order.id;
    link.textContent = 'Pedido #' + order.id;
    row.append(link, order.horario ? ' · ' + order.horario : '');
    list.append(row);
  }
  ordersList.append(list);
}

function renderMonth() {
  const year = visibleMonth.getUTCFullYear();
  const month = visibleMonth.getUTCMonth();
  const prefix = visibleMonth.toISOString().slice(0, 8);
  const count = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
  const offset = (visibleMonth.getUTCDay() + 6) % 7;
  monthLabel.textContent = monthFormat.format(visibleMonth);
  calendarDays.replaceChildren();
  for (let space = 0; space < offset; space++) calendarDays.append(document.createElement('span'));
  for (let day = 1; day <= count; day++) {
    const key = prefix + String(day).padStart(2, '0');
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = day;
    button.classList.toggle('has-deliveries', Boolean(deliveries[key]?.length));
    button.setAttribute('aria-label', dayFormat.format(asDate(key)) + (deliveries[key]?.length ? ', com entregas' : ''));
    button.setAttribute('aria-pressed', String(key === selectedDay));
    button.addEventListener('click', () => {
      calendarDays.querySelector('[aria-pressed="true"]')?.setAttribute('aria-pressed', 'false');
      selectedDay = key;
      button.setAttribute('aria-pressed', 'true');
      showDeliveries();
    });
    calendarDays.append(button);
  }
  showDeliveries();
}
agenda.querySelectorAll('[data-agenda-step]').forEach(button => button.addEventListener('click', () => {
  visibleMonth.setUTCMonth(visibleMonth.getUTCMonth() + Number(button.dataset.agendaStep));
  selectedDay = visibleMonth.toISOString().slice(0, 10);
  renderMonth();
}));
renderMonth();
calendar.hidden = false;

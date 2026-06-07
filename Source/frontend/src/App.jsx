import { useEffect, useMemo, useState } from 'react';
import {
  BriefcaseBusiness,
  CalendarDays,
  CheckCircle2,
  ClipboardList,
  LogOut,
  Search,
  ShieldCheck,
  Users,
} from 'lucide-react';
import { api } from './api.js';

const demoAccounts = [
  ['Администратор', 'admin@workerhub.local', 'admin123'],
  ['Бригадир', 'foreman@workerhub.local', 'foreman123'],
  ['Рабочий', 'worker@workerhub.local', 'worker123'],
];

export function App() {
  const [session, setSession] = useState(() => {
    const raw = localStorage.getItem('workerhub.session');
    return raw ? JSON.parse(raw) : null;
  });
  const [view, setView] = useState(() => localStorage.getItem('workerhub.view') || 'profile');
  const [error, setError] = useState('');

  useEffect(() => {
    if (session) {
      localStorage.setItem('workerhub.session', JSON.stringify(session));
    } else {
      localStorage.removeItem('workerhub.session');
    }
  }, [session]);

  useEffect(() => {
    localStorage.setItem('workerhub.view', view);
  }, [view]);

  if (!session) {
    return <AuthScreen onAuth={setSession} error={error} setError={setError} />;
  }

  const canManage = ['ADMIN', 'FOREMAN'].includes(session.user.role);
  const navItems = [
    ['profile', ShieldCheck, 'Профиль'],
    ['tasks', ClipboardList, 'Задачи'],
    ['shifts', CalendarDays, 'Смены'],
    ['workers', BriefcaseBusiness, 'Рабочие'],
    ...(canManage ? [['admin', Users, 'Управление'], ['stats', Search, 'Статистика']] : []),
  ];

  return (
    <div className="app-shell">
      <aside className="sidebar">
        <div className="brand">
          <div className="brand-mark">WH</div>
          <div>
            <strong>WorkerHub</strong>
            <span>Учет рабочих смен</span>
          </div>
        </div>
        <nav>
          {navItems.map(([id, Icon, label]) => (
            <button key={id} className={view === id ? 'active' : ''} onClick={() => setView(id)}>
              <Icon size={18} />
              {label}
            </button>
          ))}
        </nav>
        <button className="logout" onClick={() => setSession(null)}>
          <LogOut size={18} />
          Выйти
        </button>
      </aside>
      <main className="workspace">
        <header className="topbar">
          <div>
            <h1>{titleFor(view)}</h1>
            <p>{session.user.name} · {roleLabel(session.user.role)}</p>
          </div>
        </header>
        {error && <div className="alert">{error}</div>}
        <Dashboard view={view} session={session} canManage={canManage} setError={setError} />
      </main>
    </div>
  );
}

function AuthScreen({ onAuth, error, setError }) {
  const [mode, setMode] = useState('login');
  const [form, setForm] = useState({ name: '', email: 'admin@workerhub.local', password: 'admin123', age: '20' });

  const submit = async (event) => {
    event.preventDefault();
    setError('');
    try {
      const session =
        mode === 'login'
          ? await api.login(form.email, form.password)
          : await api.register(form.name, form.email, form.password, Number(form.age) || undefined);
      onAuth(session);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Ошибка авторизации');
    }
  };

  return (
    <main className="auth-layout">
      <section className="auth-panel">
        <div className="brand compact">
          <div className="brand-mark">WH</div>
          <div>
            <strong>WorkerHub</strong>
            <span>Курсовая работа · Рабочий</span>
          </div>
        </div>
        <div className="segmented">
          <button className={mode === 'login' ? 'active' : ''} onClick={() => setMode('login')}>Вход</button>
          <button className={mode === 'register' ? 'active' : ''} onClick={() => setMode('register')}>Регистрация</button>
        </div>
        <form onSubmit={submit} className="form-grid">
          {mode === 'register' && (
            <label>Имя<input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} /></label>
          )}
          <label>Электронная почта<input value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} /></label>
          <label>Пароль<input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} /></label>
          {mode === 'register' && (
            <label>Возраст<input type="number" value={form.age} onChange={(e) => setForm({ ...form, age: e.target.value })} /></label>
          )}
          {error && <div className="alert">{error}</div>}
          <button className="primary" type="submit">{mode === 'login' ? 'Войти' : 'Создать аккаунт'}</button>
        </form>
        <table className="demo-table">
          <tbody>
            {demoAccounts.map(([role, email, password]) => (
              <tr key={email}>
                <td>{role}</td>
                <td>{email}</td>
                <td>{password}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
    </main>
  );
}

function Dashboard({ view, session, canManage, setError }) {
  const [users, setUsers] = useState([]);
  const [workers, setWorkers] = useState([]);
  const [brigades, setBrigades] = useState([]);
  const [shifts, setShifts] = useState([]);
  const [tasks, setTasks] = useState([]);
  const [summary, setSummary] = useState({});
  const [filter, setFilter] = useState(() => localStorage.getItem('workerhub.taskFilter') || '');

  const load = async () => {
    setError('');
    try {
      const [brigadesData, workersData, shiftsData, tasksData] = await Promise.all([
        api.brigades(session.token),
        api.workers(session.token),
        api.shifts(session.token),
        api.tasks(session.token),
      ]);
      setBrigades(brigadesData);
      setWorkers(workersData);
      setShifts(shiftsData);
      setTasks(tasksData);
      if (canManage) {
        const [usersData, summaryData] = await Promise.all([api.users(session.token), api.summary(session.token)]);
        setUsers(usersData);
        setSummary(summaryData);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Ошибка загрузки данных');
    }
  };

  useEffect(() => {
    load();
  }, [session.token]);

  useEffect(() => {
    localStorage.setItem('workerhub.taskFilter', filter);
  }, [filter]);

  const filteredTasks = useMemo(
    () => tasks.filter((task) => `${task.title} ${task.status} ${task.priority}`.toLowerCase().includes(filter.toLowerCase())),
    [tasks, filter],
  );

  if (view === 'profile') {
    return <Profile session={session} workers={workers} tasks={tasks} shifts={shifts} />;
  }
  if (view === 'tasks') {
    return <TasksView token={session.token} tasks={filteredTasks} workers={workers} shifts={shifts} brigades={brigades} filter={filter} setFilter={setFilter} reload={load} setError={setError} />;
  }
  if (view === 'shifts') {
    return <ShiftsView token={session.token} shifts={shifts} workers={workers} brigades={brigades} reload={load} setError={setError} canManage={canManage} />;
  }
  if (view === 'workers') {
    return <WorkersView token={session.token} workers={workers} users={users} brigades={brigades} reload={load} setError={setError} canManage={canManage} />;
  }
  if (view === 'admin' && canManage) {
    return <AdminView token={session.token} users={users} reload={load} setError={setError} isAdmin={session.user.role === 'ADMIN'} />;
  }
  return <StatsView summary={summary} shifts={shifts} tasks={tasks} workers={workers} />;
}

function Profile({ session, workers, tasks, shifts }) {
  const worker = workers.find((item) => item.userId === session.user.id);
  const ownTasks = worker ? tasks.filter((task) => task.assignedTo === worker.id) : [];
  const ownShifts = worker ? shifts.filter((shift) => shift.workerId === worker.id) : [];
  return (
    <section className="content-grid">
      <Panel title="Пользователь">
        <dl className="details">
          <dt>ФИО</dt><dd>{session.user.name}</dd>
          <dt>Почта</dt><dd>{session.user.email}</dd>
          <dt>Роль</dt><dd>{roleLabel(session.user.role)}</dd>
          <dt>Возраст</dt><dd>{session.user.age || 'не указан'}</dd>
        </dl>
      </Panel>
      <Panel title="Рабочий профиль">
        {worker ? <dl className="details"><dt>Должность</dt><dd>{worker.position}</dd><dt>Квалификация</dt><dd>{worker.qualification}</dd><dt>Телефон</dt><dd>{worker.phone}</dd></dl> : <p>Профиль рабочего не назначен.</p>}
      </Panel>
      <Metric label="Мои смены" value={ownShifts.length} />
      <Metric label="Мои задачи" value={ownTasks.length} />
    </section>
  );
}

function TasksView(props) {
  const [form, setForm] = useState({ title: '', description: '', assignedTo: '', shiftId: '', brigadeId: '', priority: 'MEDIUM' });
  const submit = async (event) => {
    event.preventDefault();
    try {
      await api.createTask(props.token, { ...form });
      setForm({ title: '', description: '', assignedTo: '', shiftId: '', brigadeId: '', priority: 'MEDIUM' });
      await props.reload();
    } catch (err) {
      props.setError(err instanceof Error ? err.message : 'Ошибка создания задачи');
    }
  };

  return (
    <section className="stack">
      <div className="toolbar">
        <label className="search"><Search size={16} /><input placeholder="Фильтр задач" value={props.filter} onChange={(e) => props.setFilter(e.target.value)} /></label>
      </div>
      <DataTable headers={['Задача', 'Рабочий', 'Смена', 'Приоритет', 'Статус', '']}>
        {props.tasks.map((task) => (
          <tr key={task.id}>
            <td><strong>{task.title}</strong><span>{task.description}</span></td>
            <td>{task.worker?.position || task.assignedTo}</td>
            <td>{task.shift?.date || task.shiftId}</td>
            <td>{priorityLabel(task.priority)}</td>
            <td><span className={`badge ${task.status.toLowerCase()}`}>{taskStatusLabel(task.status)}</span></td>
            <td><button className="icon-action" onClick={() => api.completeTask(props.token, task.id).then(props.reload)} title="Завершить"><CheckCircle2 size={18} /></button></td>
          </tr>
        ))}
      </DataTable>
      <Panel title="Новая задача">
        <form className="inline-form" onSubmit={submit}>
          <input placeholder="Название" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
          <input placeholder="Описание" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
          <select value={form.assignedTo} onChange={(e) => setForm({ ...form, assignedTo: e.target.value })}>
            <option value="">Рабочий</option>
            {props.workers.map((worker) => <option key={worker.id} value={worker.id}>{worker.position}</option>)}
          </select>
          <select value={form.shiftId} onChange={(e) => {
            const shift = props.shifts.find((item) => item.id === e.target.value);
            setForm({ ...form, shiftId: e.target.value, brigadeId: shift?.brigadeId || form.brigadeId });
          }}>
            <option value="">Смена</option>
            {props.shifts.map((shift) => <option key={shift.id} value={shift.id}>{shift.date} {shift.location}</option>)}
          </select>
          <select value={form.priority} onChange={(e) => setForm({ ...form, priority: e.target.value })}>
            <option value="LOW">Низкий</option><option value="MEDIUM">Средний</option><option value="HIGH">Высокий</option>
          </select>
          <button className="primary">Добавить</button>
        </form>
      </Panel>
    </section>
  );
}

function ShiftsView(props) {
  const [form, setForm] = useState({ workerId: '', brigadeId: '', date: '2026-06-04', startTime: '08:00', endTime: '16:00', location: '' });
  const submit = async (event) => {
    event.preventDefault();
    try {
      await api.createShift(props.token, { ...form });
      await props.reload();
    } catch (err) {
      props.setError(err instanceof Error ? err.message : 'Ошибка создания смены');
    }
  };

  return (
    <section className="stack">
      <DataTable headers={['Дата', 'Время', 'Локация', 'Рабочий', 'Статус']}>
        {props.shifts.map((shift) => (
          <tr key={shift.id}><td>{shift.date}</td><td>{shift.startTime}-{shift.endTime} · {shift.durationHours} ч</td><td>{shift.location}</td><td>{shift.workerId}</td><td>{shiftStatusLabel(shift.status)}</td></tr>
        ))}
      </DataTable>
      {props.canManage && (
        <Panel title="Новая смена">
          <form className="inline-form" onSubmit={submit}>
            <select value={form.workerId} onChange={(e) => {
              const worker = props.workers.find((item) => item.id === e.target.value);
              setForm({ ...form, workerId: e.target.value, brigadeId: worker?.brigadeId || form.brigadeId });
            }}>
              <option value="">Рабочий</option>
              {props.workers.map((worker) => <option key={worker.id} value={worker.id}>{worker.position}</option>)}
            </select>
            <input type="date" value={form.date} onChange={(e) => setForm({ ...form, date: e.target.value })} />
            <input type="time" value={form.startTime} onChange={(e) => setForm({ ...form, startTime: e.target.value })} />
            <input type="time" value={form.endTime} onChange={(e) => setForm({ ...form, endTime: e.target.value })} />
            <input placeholder="Локация" value={form.location} onChange={(e) => setForm({ ...form, location: e.target.value })} />
            <button className="primary">Создать</button>
          </form>
        </Panel>
      )}
    </section>
  );
}

function WorkersView(props) {
  const [form, setForm] = useState({ userId: '', brigadeId: '', position: '', qualification: '', phone: '', status: 'ACTIVE' });
  const submit = async (event) => {
    event.preventDefault();
    try {
      await api.createWorker(props.token, { ...form, userId: form.userId || null });
      await props.reload();
    } catch (err) {
      props.setError(err instanceof Error ? err.message : 'Ошибка создания рабочего');
    }
  };

  return (
    <section className="stack">
      <DataTable headers={['Должность', 'Квалификация', 'Телефон', 'Бригада', 'Статус']}>
        {props.workers.map((worker) => (
          <tr key={worker.id}><td>{worker.position}</td><td>{worker.qualification}</td><td>{worker.phone}</td><td>{worker.brigade?.name || worker.brigadeId}</td><td>{workerStatusLabel(worker.status)}</td></tr>
        ))}
      </DataTable>
      {props.canManage && (
        <Panel title="Новый рабочий">
          <form className="inline-form" onSubmit={submit}>
            <select value={form.userId} onChange={(e) => setForm({ ...form, userId: e.target.value })}>
              <option value="">Без аккаунта</option>
              {props.users.map((user) => <option key={user.id} value={user.id}>{user.name}</option>)}
            </select>
            <select value={form.brigadeId} onChange={(e) => setForm({ ...form, brigadeId: e.target.value })}>
              <option value="">Бригада</option>
              {props.brigades.map((brigade) => <option key={brigade.id} value={brigade.id}>{brigade.name}</option>)}
            </select>
            <input placeholder="Должность" value={form.position} onChange={(e) => setForm({ ...form, position: e.target.value })} />
            <input placeholder="Квалификация" value={form.qualification} onChange={(e) => setForm({ ...form, qualification: e.target.value })} />
            <input placeholder="Телефон" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
            <button className="primary">Добавить</button>
          </form>
        </Panel>
      )}
    </section>
  );
}

function AdminView(props) {
  const [form, setForm] = useState({ name: '', email: '', password: 'worker123', age: '20', role: 'WORKER' });
  const submit = async (event) => {
    event.preventDefault();
    try {
      await api.createUser(props.token, { ...form, age: Number(form.age) });
      await props.reload();
    } catch (err) {
      props.setError(err instanceof Error ? err.message : 'Ошибка создания пользователя');
    }
  };

  return (
    <section className="stack">
      <DataTable headers={['Имя', 'Почта', 'Возраст', 'Роль']}>
        {props.users.map((user) => <tr key={user.id}><td>{user.name}</td><td>{user.email}</td><td>{user.age || '-'}</td><td>{roleLabel(user.role)}</td></tr>)}
      </DataTable>
      {props.isAdmin && (
        <Panel title="Новый пользователь">
          <form className="inline-form" onSubmit={submit}>
            <input placeholder="Имя" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            <input placeholder="Почта" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            <input placeholder="Пароль" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
            <input type="number" value={form.age} onChange={(e) => setForm({ ...form, age: e.target.value })} />
            <select value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value })}><option value="WORKER">Рабочий</option><option value="FOREMAN">Бригадир</option><option value="ADMIN">Администратор</option></select>
            <button className="primary">Создать</button>
          </form>
        </Panel>
      )}
    </section>
  );
}

function StatsView({ summary, shifts, tasks, workers }) {
  return (
    <section className="content-grid">
      {Object.entries(summary).map(([key, value]) => <Metric key={key} label={summaryLabel(key)} value={value} />)}
      <Panel title="Загрузка смен">
        <DataTable headers={['Смена', 'Локация', 'Задач']}>
          {shifts.map((shift) => <tr key={shift.id}><td>{shift.date} {shift.startTime}</td><td>{shift.location}</td><td>{tasks.filter((task) => task.shiftId === shift.id).length}</td></tr>)}
        </DataTable>
      </Panel>
      <Panel title="Рабочие по статусу">
        <DataTable headers={['Статус', 'Количество']}>
          {['ACTIVE', 'VACATION', 'DISMISSED'].map((status) => <tr key={status}><td>{workerStatusLabel(status)}</td><td>{workers.filter((worker) => worker.status === status).length}</td></tr>)}
        </DataTable>
      </Panel>
    </section>
  );
}

function Panel({ title, children }) {
  return <section className="panel"><h2>{title}</h2>{children}</section>;
}

function Metric({ label, value }) {
  return <section className="metric"><span>{label}</span><strong>{value}</strong></section>;
}

function DataTable({ headers, children }) {
  return (
    <div className="table-wrap">
      <table>
        <thead><tr>{headers.map((header) => <th key={header}>{header}</th>)}</tr></thead>
        <tbody>{children}</tbody>
      </table>
    </div>
  );
}

function titleFor(view) {
  const titles = {
    profile: 'Профиль',
    tasks: 'Рабочие задачи',
    shifts: 'Смены',
    workers: 'Рабочие',
    admin: 'Управление доступом',
    stats: 'Статистика',
  };
  return titles[view];
}

function roleLabel(role) {
  const labels = {
    ADMIN: 'Администратор',
    FOREMAN: 'Бригадир',
    WORKER: 'Рабочий',
  };
  return labels[role] || role;
}

function priorityLabel(priority) {
  const labels = {
    LOW: 'Низкий',
    MEDIUM: 'Средний',
    HIGH: 'Высокий',
  };
  return labels[priority] || priority;
}

function taskStatusLabel(status) {
  const labels = {
    NEW: 'Новая',
    IN_PROGRESS: 'В работе',
    DONE: 'Завершена',
    CANCELED: 'Отменена',
  };
  return labels[status] || status;
}

function shiftStatusLabel(status) {
  const labels = {
    PLANNED: 'Запланирована',
    ACTIVE: 'Активна',
    DONE: 'Завершена',
    CANCELED: 'Отменена',
  };
  return labels[status] || status;
}

function workerStatusLabel(status) {
  const labels = {
    ACTIVE: 'Активен',
    VACATION: 'В отпуске',
    DISMISSED: 'Уволен',
  };
  return labels[status] || status;
}

function summaryLabel(key) {
  const labels = {
    users: 'Пользователи',
    workers: 'Рабочие',
    brigades: 'Бригады',
    shifts: 'Смены',
    activeTasks: 'Активные задачи',
    completedTasks: 'Завершенные задачи',
    auditEvents: 'События аудита',
  };
  return labels[key] || key;
}

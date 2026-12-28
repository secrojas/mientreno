<x-sidebar.link icon="workouts" :href="businessRoute('workouts.index')" :active="request()->routeIs('workouts.*', 'business.workouts.*')">Entrenamientos</x-sidebar.link>
<x-sidebar.link icon="shoes" :href="route('shoes.index')" :active="request()->routeIs('shoes.*')">Zapatillas</x-sidebar.link>
<x-sidebar.link icon="races" :href="businessRoute('races.index')" :active="request()->routeIs('races.*', 'business.races.*')">Carreras</x-sidebar.link>
<x-sidebar.link icon="goals" :href="businessRoute('goals.index')" :active="request()->routeIs('goals.*', 'business.goals.*')">Objetivos</x-sidebar.link>
<x-sidebar.link icon="reports" :href="businessRoute('reports.index')" :active="request()->routeIs('reports.*', 'business.reports.*')">Reportes</x-sidebar.link>

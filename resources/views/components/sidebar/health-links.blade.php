<x-sidebar.link icon="appointments" :href="route('medical.appointments.index')" :active="request()->routeIs('medical.appointments.*')">Turnos</x-sidebar.link>
<x-sidebar.link icon="studies" :href="route('medical.index')" :active="request()->routeIs('medical.index', 'medical.report')">Estudios</x-sidebar.link>
<x-sidebar.link icon="orders" :href="route('medical.orders.index')" :active="request()->routeIs('medical.orders.*')">Órdenes</x-sidebar.link>
<x-sidebar.link icon="doctors" :href="route('medical.doctors.index')" :active="request()->routeIs('medical.doctors.*')">Profesionales</x-sidebar.link>

import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useAuth() {
    const page = usePage();

    const user = computed(() => page.props.auth?.user ?? null);
    const roles = computed(() => user.value?.roles ?? []);
    const permissions = computed(() => user.value?.permissions ?? []);
    const appConfig = computed(() => page.props.appConfig ?? {});

    const hasRole = (role) => roles.value.includes(role);
    const hasAnyRole = (targetRoles) => targetRoles.some((r) => roles.value.includes(r));
    const can = (permission) => hasRole('super_admin') || permissions.value.includes(permission);

    const formatDateTime = (isoString) => {
        if (!isoString) return '—';
        try {
            return new Intl.DateTimeFormat('id-ID', {
                dateStyle: 'medium',
                timeStyle: 'short',
            }).format(new Date(isoString));
        } catch {
            return isoString;
        }
    };

    return {
        user,
        roles,
        permissions,
        appConfig,
        hasRole,
        hasAnyRole,
        can,
        formatDateTime,
    };
}

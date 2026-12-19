export function hasPermission(permissions, key) {
    return Boolean(permissions && permissions[key])
}

export function isPrivileged(permissions) {
    return hasPermission(permissions, 'isSuperadmin')
}

export function isStrictSuperadmin(permissions) {
    return hasPermission(permissions, 'isStrictSuperadmin')
}

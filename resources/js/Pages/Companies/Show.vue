<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table'

defineProps({
    company: { type: Object, required: true },
    departments: { type: Array, default: () => [] },
})
</script>

<template>
    <Head :title="`Company ${company.kode_company}`" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">{{ company.nama_company }}</h1>
                <p class="text-sm text-muted-foreground">Company code {{ company.kode_company }} · {{ company.departments_count }} department(s)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline">
                    <Link href="/companies">Back to Companies</Link>
                </Button>
                <Button as-child>
                    <Link :href="`/companies/${company.uuid}/edit`">Edit Company</Link>
                </Button>
            </div>
        </div>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">Company details</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-4 p-4 sm:grid-cols-3 md:p-5">
                <div>
                    <div class="text-xs font-medium text-muted-foreground">Company Code</div>
                    <div class="mt-1 font-medium">{{ company.kode_company }}</div>
                </div>
                <div>
                    <div class="text-xs font-medium text-muted-foreground">Created</div>
                    <div class="mt-1">{{ company.created_at || '—' }}</div>
                </div>
                <div>
                    <div class="text-xs font-medium text-muted-foreground">Description</div>
                    <div class="mt-1 text-muted-foreground">{{ company.deskripsi || '—' }}</div>
                </div>
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <CardTitle class="text-sm font-semibold">Departments</CardTitle>
                    <CardDescription class="text-xs">{{ departments.length }} department(s) under this company</CardDescription>
                </div>
                <Button as-child size="sm">
                    <Link :href="`/departments/create?company_id=${company.id}`">+ Add Department</Link>
                </Button>
            </CardHeader>
            <Table class="min-w-[680px]">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left">
                        <TableHead class="w-[140px] p-3 font-medium">Code</TableHead>
                        <TableHead class="w-[240px] p-3 font-medium">Department Name</TableHead>
                        <TableHead class="p-3 font-medium">Description</TableHead>
                        <TableHead class="w-[120px] p-3 font-medium">Documents</TableHead>
                        <TableHead class="w-[100px] p-3 font-medium">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="department in departments" :key="department.id" class="border-b align-top last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-nowrap p-3 font-medium align-top">{{ department.kode_dept }}</TableCell>
                        <TableCell class="whitespace-normal p-3 align-top">{{ department.nama_dept }}</TableCell>
                        <TableCell class="whitespace-normal p-3 text-muted-foreground align-top">{{ department.deskripsi || '—' }}</TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <Badge variant="outline">{{ department.documents_count }}</Badge>
                        </TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <Button as-child variant="outline" size="sm">
                                <Link :href="`/departments/${department.uuid}/edit`">Edit</Link>
                            </Button>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!departments.length">
                        <TableCell colspan="5" class="whitespace-normal p-8 text-center text-muted-foreground">No departments assigned to this company.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>

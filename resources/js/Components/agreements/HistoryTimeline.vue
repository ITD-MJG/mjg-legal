<script setup>
import { CardContent } from '@/Components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table'

defineProps({ histories: { type: Array, default: () => [] } })
</script>

<template>
    <CardContent class="overflow-x-auto">
        <Table class="w-full text-sm">
            <TableHeader>
                <TableRow class="border-b text-left">
                    <TableHead class="p-2">Date</TableHead>
                    <TableHead class="p-2">By</TableHead>
                    <TableHead class="p-2">Action</TableHead>
                    <TableHead class="p-2">Note</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="h in histories" :key="h.id" class="border-b align-top">
                    <TableCell class="p-2">{{ h.tanggal_input || h.created_at }}</TableCell>
                    <TableCell class="p-2">{{ h.kode_singkatan }}</TableCell>
                    <TableCell class="p-2">{{ h.aksi }}</TableCell>
                    <TableCell class="p-2 whitespace-pre-wrap">{{ h.catatan }}</TableCell>
                </TableRow>
                <TableRow v-if="!histories.length">
                    <TableCell colspan="4" class="p-4 text-center text-muted-foreground">No history yet.</TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </CardContent>
</template>

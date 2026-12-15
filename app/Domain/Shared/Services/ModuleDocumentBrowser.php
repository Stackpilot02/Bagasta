<?php

namespace App\Domain\Shared\Services;

use App\Domain\Employee\Models\Employee;
use App\Domain\Shared\Models\ModuleDocument;
use App\Domain\Shared\Models\ModuleFolder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Penjelajah dokumen Folder Dokumen berbasis facet.
 * Menghitung daftar dokumen lintas folder beserta data facet (folder, tahun,
 * pegawai, tipe berkas, pengunggah) tanpa mengubah struktur folder yang ada.
 */
class ModuleDocumentBrowser
{
    /** Label tipe berkas dalam urutan tampil kanonik. */
    private const TYPES = [
        'pdf' => 'PDF',
        'word' => 'Word',
        'excel' => 'Excel',
        'powerpoint' => 'PowerPoint',
        'image' => 'Gambar',
        'zip' => 'ZIP',
        'link' => 'Tautan Eksternal',
        'other' => 'Lainnya',
    ];

    /** Pemetaan ekstensi ke kunci tipe berkas. */
    private const EXTENSION_GROUPS = [
        'pdf' => ['pdf'],
        'word' => ['doc', 'docx'],
        'excel' => ['xls', 'xlsx'],
        'powerpoint' => ['ppt', 'pptx'],
        'image' => ['jpg', 'jpeg', 'png'],
        'zip' => ['zip'],
    ];

    /**
     * @param  array{search?: string, folder_id?: int|null, year?: int|null, employee_id?: int|null, type?: string|null, uploader_id?: int|null, expanded_folder_ids?: array<int, int|string>}  $filters
     * @return array<string, mixed>
     */
    public function browse(string $moduleKey, array $filters = [], string $sort = 'newest', int $perPage = 20): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $folderId = isset($filters['folder_id']) ? (int) $filters['folder_id'] : null;
        $year = isset($filters['year']) ? (int) $filters['year'] : null;
        $employeeId = isset($filters['employee_id']) ? (int) $filters['employee_id'] : null;
        $type = isset($filters['type']) && $filters['type'] !== '' ? (string) $filters['type'] : null;
        $uploaderId = isset($filters['uploader_id']) ? (int) $filters['uploader_id'] : null;
        $requestedExpandedRaw = (array) ($filters['expanded_folder_ids'] ?? []);

        $folders = ModuleFolder::query()
            ->where('module_key', $moduleKey)
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name']);

        $context = $this->buildFolderContext($folders);
        $requestedExpanded = $this->normalizeExpandedIds($requestedExpandedRaw, $context['folder_ids']);

        $filtersForQuery = [
            'search' => $search,
            'folder_id' => $folderId,
            'year' => $year,
            'employee_id' => $employeeId,
            'type' => $type,
            'uploader_id' => $uploaderId,
        ];

        $documentsQuery = $this->filteredQuery($moduleKey, $filtersForQuery, [], $context);

        $documents = $this->applySort($documentsQuery, $sort)
            ->with(['file', 'creator', 'employee', 'folder'])
            ->paginate($perPage);

        $moduleTotal = ModuleDocument::query()
            ->whereHas('folder', fn (Builder $q) => $q->where('module_key', $moduleKey))
            ->count();

        $hasTaggedDocuments = ModuleDocument::query()
            ->whereHas('folder', fn (Builder $q) => $q->where('module_key', $moduleKey))
            ->whereNotNull('employee_id')
            ->exists();

        $directDocumentCounts = ModuleDocument::query()
            ->whereHas('folder', fn (Builder $q) => $q->where('module_key', $moduleKey))
            ->selectRaw('module_folder_id, COUNT(*) as aggregate')
            ->groupBy('module_folder_id')
            ->pluck('aggregate', 'module_folder_id')
            ->all();

        $totalSubtreeCounts = $this->propagateCounts($directDocumentCounts, $context['parent_map']);

        $filteredFolderQuery = $this->filteredQuery($moduleKey, $filtersForQuery, ['folder'], $context);
        $directFilteredCounts = $filteredFolderQuery
            ->selectRaw('module_folder_id, COUNT(*) as aggregate')
            ->groupBy('module_folder_id')
            ->pluck('aggregate', 'module_folder_id')
            ->all();
        $filteredSubtreeCounts = $this->propagateCounts($directFilteredCounts, $context['parent_map']);

        [$foldersTree, $emptyFolders] = $this->buildFolderLists(
            $context,
            $totalSubtreeCounts,
            $filteredSubtreeCounts,
        );

        $validSelectedFolderId = $folderId !== null && in_array($folderId, $context['folder_ids'], true)
            ? $folderId
            : null;
        $selectedAncestors = $validSelectedFolderId === null
            ? []
            : ($context['ancestor_ids'][$validSelectedFolderId] ?? []);
        $expandedFolderIds = array_values(array_unique(array_merge(
            $requestedExpanded,
            array_map('intval', $selectedAncestors),
        )));
        $visibleFolderTree = $this->buildVisibleFolderTree(
            $context,
            $totalSubtreeCounts,
            $filteredSubtreeCounts,
            $expandedFolderIds,
        );

        $years = $this->yearFacet($moduleKey, $filtersForQuery, $context, $year);
        $employees = $hasTaggedDocuments ? $this->employeeFacet($moduleKey, $filtersForQuery, $context, $employeeId) : [];
        $types = $this->typeFacet($moduleKey, $filtersForQuery, $context, $type);
        $uploaders = $this->uploaderFacet($moduleKey, $filtersForQuery, $context, $uploaderId);

        return [
            'documents' => $documents,
            'total' => $documents->total(),
            'module_total' => $moduleTotal,
            'folder_paths' => $context['paths'],
            'folder_path_segments' => $context['path_segments'],
            'folder_tree' => $visibleFolderTree,
            'expanded_folder_ids' => $expandedFolderIds,
            'folders' => $foldersTree,
            'empty_folders' => $emptyFolders,
            'years' => $years,
            'employees' => $employees,
            'types' => $types,
            'uploaders' => $uploaders,
            'has_tagged_documents' => $hasTaggedDocuments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFolderContext(Collection $folders): array
    {
        $byId = $folders->keyBy('id');
        $parentMap = [];
        $childrenMap = [];

        foreach ($folders as $folder) {
            $parentId = $folder->parent_id ? (int) $folder->parent_id : null;
            // Parent yang tidak ada di modul aktif diperlakukan sebagai root agar node tidak hilang.
            if ($parentId !== null && ! $byId->has($parentId)) {
                $parentId = null;
            }
            $parentMap[$folder->id] = $parentId;
            $childrenMap[$parentId ?? 0][] = $folder;
        }

        foreach ($childrenMap as $key => $children) {
            usort($children, fn ($a, $b) => strcasecmp($a->name, $b->name));
            $childrenMap[$key] = $children;
        }

        $paths = [];
        $pathSegments = [];
        $ancestorIds = [];
        $depths = [];
        foreach ($folders as $folder) {
            $names = [];
            $segments = [];
            $cursor = $folder;
            $guard = 0;
            $visited = [];
            while ($cursor && $guard < 50 && ! isset($visited[$cursor->id])) {
                $visited[$cursor->id] = true;
                array_unshift($names, $cursor->name);
                array_unshift($segments, ['id' => (int) $cursor->id, 'name' => $cursor->name]);
                $parentId = $parentMap[$cursor->id] ?? null;
                $cursor = $parentId ? $byId->get($parentId) : null;
                $guard++;
            }
            $paths[$folder->id] = implode(' › ', $names);
            $pathSegments[$folder->id] = $segments;
            $ancestorIds[$folder->id] = array_slice(array_column($segments, 'id'), 0, -1);
            $depths[$folder->id] = max(0, count($names) - 1);
        }

        $subtreeIds = [];
        $collect = function (int $id, array $trail = []) use (&$collect, $childrenMap, &$subtreeIds): array {
            if (isset($subtreeIds[$id])) {
                return $subtreeIds[$id];
            }
            if (isset($trail[$id])) {
                // Data siklus tidak boleh membuat rekursi tak berujung.
                return [];
            }

            $trail[$id] = true;
            $ids = [$id];
            foreach ($childrenMap[$id] ?? [] as $child) {
                $ids = array_merge($ids, $collect((int) $child->id, $trail));
            }

            return $subtreeIds[$id] = array_values(array_unique($ids));
        };
        foreach ($folders as $folder) {
            $collect((int) $folder->id);
        }

        return [
            'by_id' => $byId,
            'parent_map' => $parentMap,
            'children_map' => $childrenMap,
            'paths' => $paths,
            'path_segments' => $pathSegments,
            'ancestor_ids' => $ancestorIds,
            'depths' => $depths,
            'subtree_ids' => $subtreeIds,
            'folder_ids' => $folders->pluck('id')->map(fn ($id) => (int) $id)->all(),
        ];
    }

    /**
     * @param  array<int, int>  $directCounts
     * @param  array<int, int|null>  $parentMap
     * @return array<int, int>
     */
    private function propagateCounts(array $directCounts, array $parentMap): array
    {
        $subtree = [];

        foreach ($directCounts as $folderId => $count) {
            $cursor = (int) $folderId;
            $guard = 0;
            while ($cursor !== null && $guard < 50) {
                $subtree[$cursor] = ($subtree[$cursor] ?? 0) + (int) $count;
                $cursor = $parentMap[$cursor] ?? null;
                $guard++;
            }
        }

        return $subtree;
    }

    /**
     * @return array{0: array<int, array{id:int,name:string,depth:int,count:int,path:string}>, 1: array<int, array{id:int,name:string,depth:int,path:string}>}
     */
    private function buildFolderLists(array $context, array $totalSubtreeCounts, array $filteredSubtreeCounts): array
    {
        $foldersTree = [];
        $emptyFolders = [];

        $walk = function (int $parentKey, array $visited = []) use (&$walk, $context, $totalSubtreeCounts, $filteredSubtreeCounts, &$foldersTree, &$emptyFolders): void {
            foreach ($context['children_map'][$parentKey] ?? [] as $folder) {
                $id = (int) $folder->id;
                if (isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;

                $entry = [
                    'id' => $id,
                    'name' => $folder->name,
                    'depth' => $context['depths'][$id],
                    'path' => $context['paths'][$id],
                ];

                if (($totalSubtreeCounts[$id] ?? 0) > 0) {
                    $foldersTree[] = $entry + ['count' => $filteredSubtreeCounts[$id] ?? 0];
                } else {
                    $emptyFolders[] = $entry;
                }

                $walk($id, $visited);
            }
        };

        $walk(0);

        return [$foldersTree, $emptyFolders];
    }

    /**
     * Buang ID yang bukan integer positif atau bukan folder modul aktif.
     *
     * @param  array<int, mixed>  $ids
     * @param  array<int, int>  $folderIds
     * @return array<int, int>
     */
    private function normalizeExpandedIds(array $ids, array $folderIds): array
    {
        $normalized = [];
        foreach ($ids as $id) {
            if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
                continue;
            }
            $id = (int) $id;
            if ($id > 0 && in_array($id, $folderIds, true)) {
                $normalized[$id] = $id;
            }
        }

        return array_values($normalized);
    }

    /**
     * Susun daftar datar node yang sedang terlihat.
     *
     * @return array<int, array{id:int,name:string,depth:int,count:int,total:int,path:string,has_children:bool,expanded:bool}>
     */
    private function buildVisibleFolderTree(array $context, array $totalCounts, array $filteredCounts, array $expandedIds): array
    {
        $tree = [];
        $expanded = array_flip($expandedIds);

        $walk = function (int $parentKey, array $visited = []) use (&$walk, $context, $totalCounts, $filteredCounts, $expanded, &$tree): void {
            foreach ($context['children_map'][$parentKey] ?? [] as $folder) {
                $id = (int) $folder->id;
                if (isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;

                $hasChildren = ! empty($context['children_map'][$id]);
                $isOpen = isset($expanded[$id]);
                $tree[] = [
                    'id' => $id,
                    'name' => $folder->name,
                    'depth' => $context['depths'][$id],
                    'count' => $filteredCounts[$id] ?? 0,
                    'total' => $totalCounts[$id] ?? 0,
                    'path' => $context['paths'][$id],
                    'has_children' => $hasChildren,
                    'expanded' => $isOpen,
                ];

                if ($isOpen) {
                    $walk($id, $visited);
                }
            }
        };

        $walk(0);

        return $tree;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $except
     */
    private function filteredQuery(string $moduleKey, array $filters, array $except, array $context): Builder
    {
        $query = ModuleDocument::query()
            ->whereHas('folder', fn (Builder $q) => $q->where('module_key', $moduleKey));

        $search = $filters['search'] ?? '';
        if ($search !== '') {
            $term = mb_strtolower($search);
            $matchingFolderIds = [];
            foreach ($context['paths'] as $folderId => $path) {
                if (mb_stripos($path, $term) !== false) {
                    $matchingFolderIds[] = $folderId;
                }
            }

            $like = '%'.$this->escapeLike($search).'%';
            $query->where(function (Builder $q) use ($like, $matchingFolderIds) {
                $q->whereRaw("module_documents.title LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("module_documents.description LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('file', fn (Builder $f) => $f->whereRaw("files.original_name LIKE ? ESCAPE '!'", [$like]))
                    ->orWhereHas('employee', fn (Builder $e) => $e->whereRaw("employees.name LIKE ? ESCAPE '!'", [$like]))
                    ->orWhereIn('module_documents.module_folder_id', $matchingFolderIds);
            });
        }

        if (! in_array('folder', $except, true) && ! empty($filters['folder_id'])) {
            $folderId = (int) $filters['folder_id'];
            if (in_array($folderId, $context['folder_ids'], true)) {
                $query->whereIn('module_documents.module_folder_id', $context['subtree_ids'][$folderId] ?? [$folderId]);
            }
        }

        if (! in_array('year', $except, true) && ! empty($filters['year'])) {
            $query->where('module_documents.period_year', (int) $filters['year']);
        }

        if (! in_array('employee', $except, true) && ! empty($filters['employee_id'])) {
            $query->where('module_documents.employee_id', (int) $filters['employee_id']);
        }

        if (! in_array('uploader', $except, true) && ! empty($filters['uploader_id'])) {
            $query->where('module_documents.created_by', (int) $filters['uploader_id']);
        }

        if (! in_array('type', $except, true) && ! empty($filters['type'])) {
            $this->applyTypeFilter($query, (string) $filters['type']);
        }

        return $query;
    }

    private function applyTypeFilter(Builder $query, string $type): void
    {
        if (! array_key_exists($type, self::TYPES)) {
            return;
        }

        if ($type === 'link') {
            $query->whereNull('module_documents.file_id');

            return;
        }

        if ($type === 'other') {
            $known = array_merge(...array_values(self::EXTENSION_GROUPS));
            $placeholders = implode(',', array_fill(0, count($known), '?'));
            $query->whereNotNull('module_documents.file_id')
                ->where(function (Builder $w) use ($known, $placeholders) {
                    // Relasi berkas yatim atau ekstensi di luar kelompok dikenal masuk "Lainnya".
                    $w->whereDoesntHave('file')
                        ->orWhereHas('file', function (Builder $file) use ($known, $placeholders) {
                            $file->where(function (Builder $x) use ($known, $placeholders) {
                                $x->whereNull('extension')
                                    ->orWhereRaw('LOWER(extension) NOT IN ('.$placeholders.')', $known);
                            });
                        });
                });

            return;
        }

        $extensions = self::EXTENSION_GROUPS[$type] ?? [];
        if ($extensions !== []) {
            $placeholders = implode(',', array_fill(0, count($extensions), '?'));
            $query->whereHas('file', fn (Builder $file) => $file->whereRaw('LOWER(extension) IN ('.$placeholders.')', $extensions));
        }
    }

    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->orderBy('module_documents.id'),
            'title' => $query->orderBy('module_documents.title'),
            default => $query->orderByDesc('module_documents.id'),
        };
    }

    /**
     * @return array<int, int>
     */
    private function yearFacet(string $moduleKey, array $filters, array $context, ?int $selectedYear): array
    {
        $rows = $this->filteredQuery($moduleKey, $filters, ['year'], $context)
            ->whereNotNull('module_documents.period_year')
            ->selectRaw('module_documents.period_year as tahun, COUNT(*) as aggregate')
            ->groupBy('module_documents.period_year')
            ->orderByDesc('module_documents.period_year')
            ->pluck('aggregate', 'tahun')
            ->all();

        $years = [];
        foreach ($rows as $tahun => $count) {
            if ((int) $count > 0) {
                $years[(int) $tahun] = (int) $count;
            }
        }
        if ($selectedYear !== null && ! array_key_exists($selectedYear, $years)) {
            $years[$selectedYear] = 0;
        }
        krsort($years);

        return $years;
    }

    /**
     * @return array<int, array{id:int,name:string,count:int}>
     */
    private function employeeFacet(string $moduleKey, array $filters, array $context, ?int $selectedId): array
    {
        $rows = $this->filteredQuery($moduleKey, $filters, ['employee'], $context)
            ->whereNotNull('module_documents.employee_id')
            ->join('employees', 'employees.id', '=', 'module_documents.employee_id')
            ->select(['employees.id', 'employees.name'])
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('employees.id', 'employees.name')
            ->orderBy('employees.name')
            ->get();

        $options = [];
        foreach ($rows as $row) {
            if ((int) $row->aggregate > 0) {
                $options[] = ['id' => (int) $row->id, 'name' => $row->name, 'count' => (int) $row->aggregate];
            }
        }

        if ($selectedId !== null && ! collect($options)->contains('id', $selectedId)) {
            $employee = Employee::find($selectedId);
            if ($employee) {
                $options[] = ['id' => $employee->id, 'name' => $employee->name, 'count' => 0];
                usort($options, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
            }
        }

        return $options;
    }

    /**
     * @return array<string, array{label:string,count:int}>
     */
    private function typeFacet(string $moduleKey, array $filters, array $context, ?string $selectedType): array
    {
        $rows = $this->filteredQuery($moduleKey, $filters, ['type'], $context)
            ->leftJoin('files', 'files.id', '=', 'module_documents.file_id')
            ->selectRaw("CASE
                WHEN module_documents.file_id IS NULL THEN '__link__'
                WHEN files.id IS NULL THEN '__other__'
                WHEN files.extension IS NULL THEN '__other__'
                ELSE LOWER(files.extension)
            END as type_key, COUNT(*) as aggregate")
            ->groupBy('type_key')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $key = match ($row->type_key) {
                '__link__' => 'link',
                '__other__' => 'other',
                default => $this->extensionGroup($row->type_key),
            };
            $counts[$key] = ($counts[$key] ?? 0) + (int) $row->aggregate;
        }
        if ($selectedType !== null && array_key_exists($selectedType, self::TYPES) && ! array_key_exists($selectedType, $counts)) {
            $counts[$selectedType] = 0;
        }

        $types = [];
        foreach (self::TYPES as $key => $label) {
            if (($counts[$key] ?? 0) > 0 || $key === $selectedType) {
                $types[$key] = ['label' => $label, 'count' => $counts[$key] ?? 0];
            }
        }

        return $types;
    }

    /**
     * @return array<int, array{id:int,name:string,count:int}>
     */
    private function uploaderFacet(string $moduleKey, array $filters, array $context, ?int $selectedId): array
    {
        $rows = $this->filteredQuery($moduleKey, $filters, ['uploader'], $context)
            ->whereNotNull('module_documents.created_by')
            ->join('users', 'users.id', '=', 'module_documents.created_by')
            ->select(['users.id', 'users.name'])
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name')
            ->get();

        $options = [];
        foreach ($rows as $row) {
            if ((int) $row->aggregate > 0) {
                $options[] = ['id' => (int) $row->id, 'name' => $row->name, 'count' => (int) $row->aggregate];
            }
        }

        if ($selectedId !== null && ! collect($options)->contains('id', $selectedId)) {
            $user = User::find($selectedId);
            if ($user) {
                $options[] = ['id' => $user->id, 'name' => $user->name ?? $user->username, 'count' => 0];
                usort($options, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
            }
        }

        return $options;
    }

    private function extensionGroup(?string $extension): string
    {
        $extension = strtolower((string) $extension);
        foreach (self::EXTENSION_GROUPS as $key => $extensions) {
            if (in_array($extension, $extensions, true)) {
                return $key;
            }
        }

        return 'other';
    }

    private function escapeLike(string $term): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
    }
}

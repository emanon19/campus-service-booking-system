<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Location;
use App\Support\SearchCriteria;
use App\Support\SearchCriteriaBuilder;
use PDO;
use RuntimeException;

final class LocationRepository extends BaseRepository implements LocationRepositoryInterface
{
    protected string $table = 'locations';

    private SearchCriteriaBuilder $criteriaBuilder;

    public function __construct()
    {
        parent::__construct();

        $this->criteriaBuilder = new SearchCriteriaBuilder(
            [
                'id' => 'id',
                'name' => 'name',
                'building' => 'building',
                'floor' => 'floor',
                'room_number' => 'room_number',
                'is_active' => 'is_active',
                'created_at' => 'created_at',
                'updated_at' => 'updated_at',
            ],
            [
                'name',
                'building',
                'floor',
                'room_number',
                'description',
            ]
        );
    }

    /**
     * @param int $id
     */
    public function findById(int $id): ?Location
    {
        $sql = sprintf(
            'SELECT id, name, building, floor, room_number, description,
                    is_active, created_at, updated_at
             FROM %s
             WHERE id = :id
             LIMIT 1',
            $this->quoteIdentifier($this->table)
        );

        $row = $this->fetchOne($sql, [
            'id' => $id,
        ]);

        return $row !== null
            ? $this->hydrate($row)
            : null;
    }

    /**
     * @param string $name
     */
    public function findByName(string $name): ?Location
    {
        $sql = sprintf(
            'SELECT id, name, building, floor, room_number, description,
                    is_active, created_at, updated_at
             FROM %s
             WHERE name = :name
             LIMIT 1',
            $this->quoteIdentifier($this->table)
        );

        $row = $this->fetchOne($sql, [
            'name' => $name,
        ]);

        return $row !== null
            ? $this->hydrate($row)
            : null;
    }

    /**
     * @param SearchCriteria $criteria
     * @return array{
     *     items: Location[],
     *     total: int,
     *     limit: ?int,
     *     offset: ?int
     * }
     */
    public function search(SearchCriteria $criteria): array
    {
        $filterMap = [
            'id' => 'id',
            'building' => 'building',
            'floor' => 'floor',
            'room_number' => 'room_number',
            'is_active' => 'is_active',
        ];

        $filterResult = $this->criteriaBuilder->buildFilters(
            $criteria->filters(),
            $filterMap
        );

        $searchResult = $this->criteriaBuilder->buildSearch(
            $criteria->search()
        );

        $conditions = [];

        if ($filterResult['sql'] !== '') {
            $conditions[] = substr(
                $filterResult['sql'],
                strlen('WHERE ')
            );
        }

        if ($searchResult['sql'] !== '') {
            $conditions[] = $searchResult['sql'];
        }

        $whereClause = $conditions !== []
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        $parameters = array_merge(
            $filterResult['parameters'],
            $searchResult['parameters']
        );

        $countSql = sprintf(
            'SELECT COUNT(*)
             FROM %s%s',
            $this->quoteIdentifier($this->table),
            $whereClause
        );

        $total = (int) $this->fetchColumn(
            $countSql,
            $parameters
        );

        $sql = sprintf(
            'SELECT id, name, building, floor, room_number, description,
                    is_active, created_at, updated_at
             FROM %s%s',
            $this->quoteIdentifier($this->table),
            $whereClause
        );

        $sortClause = $this->criteriaBuilder->buildSort($criteria);

        $sql .= $sortClause !== ''
            ? ' ' . $sortClause
            : ' ORDER BY id ASC';

        $paginationClause = $this->criteriaBuilder->buildPagination(
            $criteria
        );

        if ($paginationClause !== '') {
            $sql .= ' ' . $paginationClause;
        }

        $rows = $this->fetchAll($sql, $parameters);

        $items = array_map(
            fn (array $row): Location => $this->hydrate($row),
            $rows
        );

        return [
            'items' => $items,
            'total' => $total,
            'limit' => $criteria->limit(),
            'offset' => $criteria->offset(),
        ];
    }

    /**
     * @param int $page
     * @param int $perPage
     * @return array{
     *     items: Location[],
     *     total: int,
     *     page: int,
     *     per_page: int,
     *     total_pages: int
     * }
     */
    public function paginate(int $page, int $perPage): array
    {
        if ($page < 1) {
            throw new RuntimeException(
                'Page must be greater than zero.'
            );
        }

        if ($perPage < 1) {
            throw new RuntimeException(
                'Per-page value must be greater than zero.'
            );
        }

        $criteria = new SearchCriteria(
            limit: $perPage,
            offset: ($page - 1) * $perPage
        );

        $result = $this->search($criteria);

        $total = $result['total'];

        return [
            'items' => $result['items'],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $total === 0
                ? 0
                : (int) ceil($total / $perPage),
        ];
    }

    /**
     * @param bool $activeOnly
     * @return Location[]
     */
    public function findAll(bool $activeOnly = false): array
    {
        $criteria = new SearchCriteria(
            filters: $activeOnly
                ? ['is_active' => true]
                : []
        );

        return $this->search($criteria)['items'];
    }

    /**
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool
    {
        return $this->recordExists($id);
    }

    /**
     * @param string $name
     * @param int|null $excludeId
     */
    public function existsByName(
        string $name,
        ?int $excludeId = null
    ): bool {
        $sql = sprintf(
            'SELECT 1
             FROM %s
             WHERE name = :name',
            $this->quoteIdentifier($this->table)
        );

        $parameters = [
            'name' => $name,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $parameters['exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        return $this->fetchColumn(
            $sql,
            $parameters
        ) !== null;
    }

    /**
     * @param Location $location
     */
    public function create(Location $location): Location
    {
        $sql = sprintf(
            'INSERT INTO %s (
                name,
                building,
                floor,
                room_number,
                description,
                is_active
             )
             VALUES (
                :name,
                :building,
                :floor,
                :room_number,
                :description,
                :is_active
             )
             RETURNING id, name, building, floor, room_number, description,
                       is_active, created_at, updated_at',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':name',
            $location->getName(),
            PDO::PARAM_STR
        );

        $this->bindNullableString(
            $statement,
            ':building',
            $location->getBuilding()
        );

        $this->bindNullableString(
            $statement,
            ':floor',
            $location->getFloor()
        );

        $this->bindNullableString(
            $statement,
            ':room_number',
            $location->getRoomNumber()
        );

        $this->bindNullableString(
            $statement,
            ':description',
            $location->getDescription()
        );

        $statement->bindValue(
            ':is_active',
            $location->isActive(),
            PDO::PARAM_BOOL
        );

        $statement->execute();

        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException(
                'Location creation failed.'
            );
        }

        return $this->hydrate($row);
    }

    /**
     * @param Location $location
     */
    public function save(Location $location): Location
    {
        $id = $location->getId();

        if ($id === null) {
            throw new RuntimeException(
                'Location ID is required for update.'
            );
        }

        $sql = sprintf(
            'UPDATE %s
             SET
                name = :name,
                building = :building,
                floor = :floor,
                room_number = :room_number,
                description = :description,
                is_active = :is_active,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id
             RETURNING id, name, building, floor, room_number, description,
                       is_active, created_at, updated_at',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':name',
            $location->getName(),
            PDO::PARAM_STR
        );

        $this->bindNullableString(
            $statement,
            ':building',
            $location->getBuilding()
        );

        $this->bindNullableString(
            $statement,
            ':floor',
            $location->getFloor()
        );

        $this->bindNullableString(
            $statement,
            ':room_number',
            $location->getRoomNumber()
        );

        $this->bindNullableString(
            $statement,
            ':description',
            $location->getDescription()
        );

        $statement->bindValue(
            ':is_active',
            $location->isActive(),
            PDO::PARAM_BOOL
        );

        $statement->execute();

        $row = $statement->fetch();

        if ($row === false) {
            throw new RuntimeException(
                'Location update failed.'
            );
        }

        return $this->hydrate($row);
    }

    /**
     * @param int $id
     */
    public function deactivate(int $id): bool
    {
        return $this->setActiveState($id, false);
    }

    /**
     * @param int $id
     */
    public function activate(int $id): bool
    {
        return $this->setActiveState($id, true);
    }

    /**
     * @param int $locationId
     */
    public function countResources(int $locationId): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM resources
            WHERE location_id = :location_id
        ';

        return (int) $this->fetchColumn(
            $sql,
            [
                'location_id' => $locationId,
            ]
        );
    }

    /**
     * @param int $locationId
     */
    public function hasResources(int $locationId): bool
    {
        return $this->countResources($locationId) > 0;
    }

    /**
     * @param int $id
     * @param bool $isActive
     */
    private function setActiveState(
        int $id,
        bool $isActive
    ): bool {
        $sql = sprintf(
            'UPDATE %s
             SET
                is_active = :is_active,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id',
            $this->quoteIdentifier($this->table)
        );

        $statement = $this->db->prepare($sql);

        $statement->bindValue(
            ':id',
            $id,
            PDO::PARAM_INT
        );

        $statement->bindValue(
            ':is_active',
            $isActive,
            PDO::PARAM_BOOL
        );

        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /**
     * Bind a nullable string value.
     *
     * @param \PDOStatement $statement Parameter statement.
     * @param string $parameter Parameter name.
     * @param string|null $value Parameter value.
     */
    private function bindNullableString(
        \PDOStatement $statement,
        string $parameter,
        ?string $value
    ): void {
        if ($value === null) {
            $statement->bindValue(
                $parameter,
                null,
                PDO::PARAM_NULL
            );

            return;
        }

        $statement->bindValue(
            $parameter,
            $value,
            PDO::PARAM_STR
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Location
    {
        return new Location(
            id: (int) $row['id'],
            name: (string) $row['name'],
            building: $row['building'] !== null
                ? (string) $row['building']
                : null,
            floor: $row['floor'] !== null
                ? (string) $row['floor']
                : null,
            roomNumber: $row['room_number'] !== null
                ? (string) $row['room_number']
                : null,
            description: $row['description'] !== null
                ? (string) $row['description']
                : null,
            isActive: (bool) $row['is_active'],
            createdAt: $row['created_at'] !== null
                ? (string) $row['created_at']
                : null,
            updatedAt: $row['updated_at'] !== null
                ? (string) $row['updated_at']
                : null,
        );
    }
}
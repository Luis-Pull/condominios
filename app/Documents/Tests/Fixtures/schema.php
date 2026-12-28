<?php

/*
| The tables of documents in PostgreSQL, as the catalog describes them for the tenant `t1`. They come from
| the DDL of the adopted design of the database, not from the migrations: a difference is a defect of a migration.
| The design left the references to `users` without a key until the authentication was decided: here they have it.
*/

return [
    'DOC_documents' => [
        'columns' => [
            'id'                => 'bigint not null default nextval(\'"DOC_documents_id_seq"\'::regclass)',
            'tenant_id'         => 'character varying(63) not null default \'t1\'::character varying',
            'site_id'           => 'bigint not null',
            'documentable_type' => 'character varying(255)',
            'documentable_id'   => 'bigint',
            'unit_id'           => 'bigint',
            'category'          => 'character varying(255) not null',
            'title'             => 'character varying(255) not null',
            'disk'              => 'character varying(255) not null',
            'path'              => 'character varying(255) not null',
            'mime_type'         => 'character varying(255) not null',
            'size'              => 'bigint not null',
            'checksum'          => 'character(64) not null',
            'visibility'        => 'character varying(255) not null',
            'uploaded_by'       => 'bigint',
            'created_at'        => 'timestamp(0) without time zone',
            'updated_at'        => 'timestamp(0) without time zone',
            'deleted_at'        => 'timestamp(0) without time zone',
        ],
        'constraints' => [
            'DOC_documents_key_unique'          => 'UNIQUE (tenant_id, site_id, id)',
            'DOC_documents_pkey'                => 'PRIMARY KEY (id)',
            'DOC_documents_site_id_foreign'     => 'FOREIGN KEY (tenant_id, site_id) REFERENCES "ORG_sites"(tenant_id, id) ON DELETE RESTRICT',
            'DOC_documents_unit_id_foreign'     => 'FOREIGN KEY (tenant_id, site_id, unit_id) REFERENCES "REG_units"(tenant_id, site_id, id) ON DELETE RESTRICT',
            'DOC_documents_uploaded_by_foreign' => 'FOREIGN KEY (tenant_id, uploaded_by) REFERENCES users(tenant_id, id) ON DELETE RESTRICT',
        ],
        'indexes' => [],
    ],
];

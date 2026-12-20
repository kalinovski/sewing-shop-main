-- smm-admin tables, owned by this app since the merge (2026-12-06).
-- Foreign keys point at the shared tables: shops, products, media, users.

CREATE TABLE `smm_ai_generations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `social_network_id` bigint(20) unsigned DEFAULT NULL,
  `prompt_template_id` bigint(20) unsigned DEFAULT NULL,
  `content_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `content_item_id` bigint(20) unsigned DEFAULT NULL,
  `request_prompt` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `raw_response` longtext COLLATE utf8mb4_unicode_ci,
  `parsed_payload` json DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_ai_generations_social_network_id_foreign` (`social_network_id`),
  KEY `smm_ai_generations_prompt_template_id_foreign` (`prompt_template_id`),
  KEY `smm_ai_generations_content_schedule_id_foreign` (`content_schedule_id`),
  KEY `smm_ai_generations_content_item_id_foreign` (`content_item_id`),
  KEY `smm_ai_generations_type_created_at_index` (`type`,`created_at`),
  CONSTRAINT `smm_ai_generations_content_item_id_foreign` FOREIGN KEY (`content_item_id`) REFERENCES `smm_content_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_ai_generations_content_schedule_id_foreign` FOREIGN KEY (`content_schedule_id`) REFERENCES `smm_content_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_ai_generations_prompt_template_id_foreign` FOREIGN KEY (`prompt_template_id`) REFERENCES `smm_prompt_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_ai_generations_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_board_projects_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_section_defs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `field_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_board_section_defs_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_statuses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_done` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_board_statuses_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_ticket_comments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_board_ticket_comments_user_id_foreign` (`user_id`),
  KEY `smm_board_ticket_comments_ticket_id_created_at_index` (`ticket_id`,`created_at`),
  CONSTRAINT `smm_board_ticket_comments_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `smm_board_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `smm_board_ticket_comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_ticket_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'file',
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_board_ticket_files_ticket_id_foreign` (`ticket_id`),
  CONSTRAINT `smm_board_ticket_files_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `smm_board_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_ticket_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `url` varchar(2048) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_board_ticket_links_ticket_id_sort_order_index` (`ticket_id`,`sort_order`),
  CONSTRAINT `smm_board_ticket_links_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `smm_board_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_ticket_relations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `related_ticket_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_board_ticket_relations_ticket_id_related_ticket_id_unique` (`ticket_id`,`related_ticket_id`),
  KEY `smm_board_ticket_relations_related_ticket_id_index` (`related_ticket_id`),
  CONSTRAINT `smm_board_ticket_relations_related_ticket_id_foreign` FOREIGN KEY (`related_ticket_id`) REFERENCES `smm_board_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `smm_board_ticket_relations_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `smm_board_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_ticket_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `section_def_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_board_ticket_sections_section_def_id_foreign` (`section_def_id`),
  KEY `smm_board_ticket_sections_ticket_id_sort_order_index` (`ticket_id`,`sort_order`),
  CONSTRAINT `smm_board_ticket_sections_section_def_id_foreign` FOREIGN KEY (`section_def_id`) REFERENCES `smm_board_section_defs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_board_ticket_sections_ticket_id_foreign` FOREIGN KEY (`ticket_id`) REFERENCES `smm_board_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `status_id` bigint(20) unsigned NOT NULL,
  `type_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `priority` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `due_date` date DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_board_tickets_status_id_foreign` (`status_id`),
  KEY `smm_board_tickets_type_id_foreign` (`type_id`),
  KEY `smm_board_tickets_created_by_foreign` (`created_by`),
  KEY `smm_board_tickets_project_id_status_id_sort_order_index` (`project_id`,`status_id`,`sort_order`),
  KEY `smm_board_tickets_project_id_due_date_index` (`project_id`,`due_date`),
  CONSTRAINT `smm_board_tickets_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_board_tickets_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `smm_board_projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `smm_board_tickets_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `smm_board_statuses` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `smm_board_tickets_type_id_foreign` FOREIGN KEY (`type_id`) REFERENCES `smm_board_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_board_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_board_types_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_business_contexts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `available_hours_per_week` smallint(5) unsigned NOT NULL DEFAULT '12',
  `timezone` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Europe/Warsaw',
  `language` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `currency` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_campaigns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `priority` tinyint(3) unsigned NOT NULL DEFAULT '5',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_campaigns_starts_on_ends_on_index` (`starts_on`,`ends_on`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_content_item_media` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `content_item_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `purpose` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'attachment',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_content_item_media_content_item_id_foreign` (`content_item_id`),
  CONSTRAINT `smm_content_item_media_content_item_id_foreign` FOREIGN KEY (`content_item_id`) REFERENCES `smm_content_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_content_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `social_network_id` bigint(20) unsigned NOT NULL,
  `content_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `schedule_day_id` bigint(20) unsigned DEFAULT NULL,
  `prompt_template_id` bigint(20) unsigned DEFAULT NULL,
  `scheduled_for` date NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `format` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brief` text COLLATE utf8mb4_unicode_ci,
  `media_content_id` bigint(20) unsigned DEFAULT NULL,
  `media_content_file_id` bigint(20) unsigned DEFAULT NULL,
  `media_content_file_ids` json DEFAULT NULL,
  `link_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `external_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `publish_error` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'backlog',
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_content_items_content_schedule_id_foreign` (`content_schedule_id`),
  KEY `smm_content_items_prompt_template_id_foreign` (`prompt_template_id`),
  KEY `smm_content_items_social_network_id_scheduled_for_index` (`social_network_id`,`scheduled_for`),
  KEY `smm_content_items_status_index` (`status`),
  KEY `smm_content_items_schedule_day_id_foreign` (`schedule_day_id`),
  KEY `smm_content_items_media_content_id_foreign` (`media_content_id`),
  KEY `smm_content_items_media_content_file_id_foreign` (`media_content_file_id`),
  CONSTRAINT `smm_content_items_content_schedule_id_foreign` FOREIGN KEY (`content_schedule_id`) REFERENCES `smm_content_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_content_items_media_content_file_id_foreign` FOREIGN KEY (`media_content_file_id`) REFERENCES `media` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_content_items_media_content_id_foreign` FOREIGN KEY (`media_content_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_content_items_prompt_template_id_foreign` FOREIGN KEY (`prompt_template_id`) REFERENCES `smm_prompt_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_content_items_schedule_day_id_foreign` FOREIGN KEY (`schedule_day_id`) REFERENCES `smm_schedule_days` (`id`) ON DELETE CASCADE,
  CONSTRAINT `smm_content_items_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_content_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `social_network_id` bigint(20) unsigned NOT NULL,
  `prompt_template_id` bigint(20) unsigned DEFAULT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `month` tinyint(3) unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `generated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_content_schedules_social_network_id_year_month_unique` (`social_network_id`,`year`,`month`),
  KEY `smm_content_schedules_prompt_template_id_foreign` (`prompt_template_id`),
  CONSTRAINT `smm_content_schedules_prompt_template_id_foreign` FOREIGN KEY (`prompt_template_id`) REFERENCES `smm_prompt_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_content_schedules_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_etsy_listings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `social_network_id` bigint(20) unsigned DEFAULT NULL,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `result` json DEFAULT NULL,
  `images` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_etsy_listings_social_network_id_foreign` (`social_network_id`),
  KEY `smm_etsy_listings_shop_id_foreign` (`shop_id`),
  CONSTRAINT `smm_etsy_listings_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_etsy_listings_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_etsy_order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `etsy_listing_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `media_content_id` bigint(20) unsigned DEFAULT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT '1',
  `unit_price` decimal(12,2) DEFAULT NULL,
  `line_total` decimal(12,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_etsy_order_items_order_id_foreign` (`order_id`),
  KEY `smm_etsy_order_items_media_content_id_foreign` (`media_content_id`),
  KEY `smm_etsy_order_items_product_name_index` (`product_name`),
  KEY `smm_etsy_order_items_etsy_listing_id_index` (`etsy_listing_id`),
  CONSTRAINT `smm_etsy_order_items_media_content_id_foreign` FOREIGN KEY (`media_content_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_etsy_order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `smm_etsy_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_etsy_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `etsy_order_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_message_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_datetime` timestamp NULL DEFAULT NULL,
  `email_datetime` timestamp NULL DEFAULT NULL,
  `currency` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `order_total` decimal(12,2) DEFAULT NULL,
  `original_total` decimal(12,2) DEFAULT NULL,
  `discount_amount` decimal(12,2) DEFAULT NULL,
  `discount_code` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `raw_subject` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `raw_html` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_etsy_orders_email_message_id_unique` (`email_message_id`),
  UNIQUE KEY `smm_etsy_orders_etsy_order_id_unique` (`etsy_order_id`),
  KEY `smm_etsy_orders_order_datetime_index` (`order_datetime`),
  KEY `smm_etsy_orders_shop_id_index` (`shop_id`),
  CONSTRAINT `smm_etsy_orders_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_marketing_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `platform_targets` json DEFAULT NULL,
  `priority_product_ids` json DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `summary` longtext COLLATE utf8mb4_unicode_ci,
  `request_prompt` longtext COLLATE utf8mb4_unicode_ci,
  `raw_response` longtext COLLATE utf8mb4_unicode_ci,
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `generated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_marketing_plans_period_start_period_end_index` (`period_start`,`period_end`),
  KEY `smm_marketing_plans_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_network_idea_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `network_idea_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'file',
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_network_idea_files_network_idea_id_foreign` (`network_idea_id`),
  CONSTRAINT `smm_network_idea_files_network_idea_id_foreign` FOREIGN KEY (`network_idea_id`) REFERENCES `smm_network_ideas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_network_ideas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `social_network_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_network_ideas_social_network_id_sort_order_index` (`social_network_id`,`sort_order`),
  CONSTRAINT `smm_network_ideas_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_platform_connections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `social_network_id` bigint(20) unsigned NOT NULL,
  `provider` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_token` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `refresh_token` text COLLATE utf8mb4_unicode_ci,
  `expires_at` timestamp NULL DEFAULT NULL,
  `provider_user_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider_username` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_plat_conn_user_net_provider_uq` (`user_id`,`social_network_id`,`provider`),
  KEY `smm_platform_connections_social_network_id_foreign` (`social_network_id`),
  CONSTRAINT `smm_platform_connections_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `smm_platform_connections_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_platforms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `output_schema` json DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_platforms_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_prompt_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `social_network_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `output_schema` json DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_prompt_templates_social_network_id_slug_unique` (`social_network_id`,`slug`),
  CONSTRAINT `smm_prompt_templates_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_publication_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned DEFAULT NULL,
  `social_network_id` bigint(20) unsigned DEFAULT NULL,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `media_content_id` bigint(20) unsigned DEFAULT NULL,
  `published_on` date NOT NULL,
  `platform_id` bigint(20) unsigned DEFAULT NULL,
  `format` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `angle` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_publication_history_task_id_foreign` (`task_id`),
  KEY `smm_publication_history_social_network_id_foreign` (`social_network_id`),
  KEY `smm_publication_history_shop_id_foreign` (`shop_id`),
  KEY `smm_publication_history_published_on_platform_index` (`published_on`),
  KEY `smm_publication_history_media_content_id_index` (`media_content_id`),
  KEY `smm_publication_history_platform_id_foreign` (`platform_id`),
  CONSTRAINT `smm_publication_history_media_content_id_foreign` FOREIGN KEY (`media_content_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_publication_history_platform_id_foreign` FOREIGN KEY (`platform_id`) REFERENCES `smm_platforms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_publication_history_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_publication_history_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_publication_history_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `smm_tasks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_schedule_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `content_schedule_id` bigint(20) unsigned NOT NULL,
  `social_network_id` bigint(20) unsigned NOT NULL,
  `scheduled_for` date NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_schedule_days_content_schedule_id_scheduled_for_unique` (`content_schedule_id`,`scheduled_for`),
  KEY `smm_schedule_days_social_network_id_scheduled_for_index` (`social_network_id`,`scheduled_for`),
  CONSTRAINT `smm_schedule_days_content_schedule_id_foreign` FOREIGN KEY (`content_schedule_id`) REFERENCES `smm_content_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `smm_schedule_days_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_shop_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_shop_files_shop_id_foreign` (`shop_id`),
  CONSTRAINT `smm_shop_files_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_social_network_follower_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `social_network_id` bigint(20) unsigned NOT NULL,
  `followers_count` int(10) unsigned NOT NULL,
  `recorded_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_sn_follower_snap_unique` (`social_network_id`,`recorded_on`),
  KEY `smm_sn_follower_snap_idx` (`social_network_id`,`recorded_on`),
  CONSTRAINT `smm_social_network_follower_snapshots_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_social_networks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `platform_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `base_prompt` text COLLATE utf8mb4_unicode_ci,
  `profile_url` varchar(2048) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hint` text COLLATE utf8mb4_unicode_ci,
  `followers_count` int(10) unsigned DEFAULT NULL,
  `has_api` tinyint(1) NOT NULL DEFAULT '0',
  `api_notes` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_social_networks_slug_unique` (`slug`),
  KEY `smm_social_networks_shop_id_foreign` (`shop_id`),
  KEY `smm_social_networks_platform_id_foreign` (`platform_id`),
  CONSTRAINT `smm_social_networks_platform_id_foreign` FOREIGN KEY (`platform_id`) REFERENCES `smm_platforms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_social_networks_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_system_prompts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `smm_system_prompts_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smm_tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `marketing_plan_id` bigint(20) unsigned DEFAULT NULL,
  `social_network_id` bigint(20) unsigned DEFAULT NULL,
  `shop_id` bigint(20) unsigned DEFAULT NULL,
  `media_content_id` bigint(20) unsigned DEFAULT NULL,
  `campaign_id` bigint(20) unsigned DEFAULT NULL,
  `scheduled_for` date NOT NULL,
  `time_slot` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `platform_id` bigint(20) unsigned DEFAULT NULL,
  `format` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `goal` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `angle` text COLLATE utf8mb4_unicode_ci,
  `required_media` json DEFAULT NULL,
  `priority` tinyint(3) unsigned NOT NULL DEFAULT '5',
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `brief` text COLLATE utf8mb4_unicode_ci,
  `media_description` text COLLATE utf8mb4_unicode_ci,
  `selected_media_file_ids` json DEFAULT NULL,
  `generated_content` json DEFAULT NULL,
  `content_generated_at` timestamp NULL DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `publish_error` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smm_tasks_marketing_plan_id_foreign` (`marketing_plan_id`),
  KEY `smm_tasks_social_network_id_foreign` (`social_network_id`),
  KEY `smm_tasks_shop_id_foreign` (`shop_id`),
  KEY `smm_tasks_media_content_id_foreign` (`media_content_id`),
  KEY `smm_tasks_campaign_id_foreign` (`campaign_id`),
  KEY `smm_tasks_scheduled_for_status_index` (`scheduled_for`,`status`),
  KEY `smm_tasks_status_scheduled_for_index` (`status`,`scheduled_for`),
  KEY `smm_tasks_platform_id_foreign` (`platform_id`),
  CONSTRAINT `smm_tasks_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `smm_campaigns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_tasks_marketing_plan_id_foreign` FOREIGN KEY (`marketing_plan_id`) REFERENCES `smm_marketing_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_tasks_media_content_id_foreign` FOREIGN KEY (`media_content_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_tasks_platform_id_foreign` FOREIGN KEY (`platform_id`) REFERENCES `smm_platforms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_tasks_shop_id_foreign` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `smm_tasks_social_network_id_foreign` FOREIGN KEY (`social_network_id`) REFERENCES `smm_social_networks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


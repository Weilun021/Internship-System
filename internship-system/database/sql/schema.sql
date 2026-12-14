-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin.
-- Schema only, exported from XAMPP MariaDB 10.11.19. Contains no user records.
-- Import into a NEW EMPTY database. Do not import over an existing project database.
SET NAMES utf8mb4;

CREATE TABLE `training_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `application_deadline` datetime DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'open',
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `remark` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `training_sessions_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` varchar(32) NOT NULL DEFAULT 'student',
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `phone_number` varchar(24) DEFAULT NULL,
  `student_id` char(7) DEFAULT NULL,
  `faculty` varchar(10) DEFAULT NULL,
  `branch` varchar(20) DEFAULT NULL,
  `profile_photo_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `education` text DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `training_session_id` bigint(20) unsigned DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `course` varchar(255) DEFAULT NULL,
  `university` varchar(255) DEFAULT NULL,
  `preferred_positions` varchar(255) DEFAULT NULL,
  `preferred_location` varchar(255) DEFAULT NULL,
  `portfolio_url` text DEFAULT NULL,
  `github_url` text DEFAULT NULL,
  `linkedin_url` text DEFAULT NULL,
  `cgpa` decimal(3,2) DEFAULT NULL,
  `available_from` date DEFAULT NULL,
  `available_until` date DEFAULT NULL,
  `talent_resume_id` bigint(20) unsigned DEFAULT NULL,
  `registration_verification_required` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_student_id_unique` (`student_id`),
  KEY `users_role_index` (`role`),
  KEY `users_status_index` (`status`),
  KEY `users_created_by_foreign` (`created_by`),
  KEY `users_training_session_id_foreign` (`training_session_id`),
  KEY `users_talent_resume_id_foreign` (`talent_resume_id`),
  CONSTRAINT `users_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_resources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `training_session_id` bigint(20) unsigned DEFAULT NULL,
  `faculty` varchar(16) DEFAULT NULL,
  `category` varchar(40) NOT NULL,
  `title` varchar(160) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `extension` varchar(8) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `description` text DEFAULT NULL,
  `original_name` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_resources_uploaded_by_foreign` (`uploaded_by`),
  KEY `student_resources_training_session_id_foreign` (`training_session_id`),
  CONSTRAINT `student_resources_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`),
  CONSTRAINT `student_resources_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_resource_files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_resource_id` bigint(20) unsigned NOT NULL,
  `original_name` varchar(200) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `extension` varchar(8) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_resource_files_student_resource_id_foreign` (`student_resource_id`),
  CONSTRAINT `student_resource_files_student_resource_id_foreign` FOREIGN KEY (`student_resource_id`) REFERENCES `student_resources` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supervisor_capacities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `supervisor_id` bigint(20) unsigned NOT NULL,
  `training_session_id` bigint(20) unsigned NOT NULL,
  `capacity` smallint(5) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `supervisor_capacities_supervisor_id_training_session_id_unique` (`supervisor_id`,`training_session_id`),
  KEY `supervisor_capacities_training_session_id_foreign` (`training_session_id`),
  CONSTRAINT `supervisor_capacities_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `supervisor_capacities_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supervisor_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `training_session_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `supervisor_id` bigint(20) unsigned NOT NULL,
  `assigned_by` bigint(20) unsigned NOT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `supervisor_assignments_training_session_id_student_id_unique` (`training_session_id`,`student_id`),
  KEY `supervisor_assignments_student_id_foreign` (`student_id`),
  KEY `supervisor_assignments_supervisor_id_foreign` (`supervisor_id`),
  KEY `supervisor_assignments_assigned_by_foreign` (`assigned_by`),
  CONSTRAINT `supervisor_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`),
  CONSTRAINT `supervisor_assignments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `supervisor_assignments_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `supervisor_assignments_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_resumes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `original_name` varchar(200) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_resumes_user_id_foreign` (`user_id`),
  CONSTRAINT `student_resumes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `submission_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `training_session_id` bigint(20) unsigned NOT NULL,
  `kind` varchar(255) NOT NULL,
  `title` varchar(160) NOT NULL,
  `instructions` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `submission_templates_training_session_id_foreign` (`training_session_id`),
  CONSTRAINT `submission_templates_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_codes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `purpose` varchar(24) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `expires_at` timestamp NOT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_codes_user_id_purpose_unique` (`user_id`,`purpose`),
  CONSTRAINT `email_codes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pending_registrations` (
  `id` varchar(64) NOT NULL,
  `email` varchar(254) NOT NULL,
  `payload` text NOT NULL,
  `code_hash` varchar(255) DEFAULT NULL,
  `attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `pending_registrations_email_index` (`email`),
  KEY `pending_registrations_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_cohort_expiries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `training_session_id` bigint(20) unsigned NOT NULL,
  `expired_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_cohort_expiries_student_id_training_session_id_unique` (`student_id`,`training_session_id`),
  KEY `student_cohort_expiries_training_session_id_foreign` (`training_session_id`),
  CONSTRAINT `student_cohort_expiries_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `student_cohort_expiries_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `account_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned NOT NULL,
  `previous_role` varchar(255) NOT NULL,
  `new_role` varchar(255) NOT NULL,
  `previous_status` varchar(255) NOT NULL,
  `new_status` varchar(255) NOT NULL,
  `reason` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `account_changes_account_id_foreign` (`account_id`),
  KEY `account_changes_actor_id_foreign` (`actor_id`),
  CONSTRAINT `account_changes_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `users` (`id`),
  CONSTRAINT `account_changes_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `companies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `recruiting_status` varchar(255) NOT NULL DEFAULT 'not_confirmed',
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `address` varchar(500) DEFAULT NULL,
  `industry` varchar(160) DEFAULT NULL,
  `registration_number` varchar(100) DEFAULT NULL,
  `registration_document_path` varchar(255) DEFAULT NULL,
  `verification_status` varchar(255) NOT NULL DEFAULT 'pending',
  `verification_comment` text DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `website` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `registration_document_name` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_user_id_unique` (`user_id`),
  KEY `companies_verified_by_foreign` (`verified_by`),
  CONSTRAINT `companies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `companies_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `internship_opportunities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint(20) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `location` varchar(160) NOT NULL,
  `description` text NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'needs_review',
  `closing_date` date DEFAULT NULL,
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `training_session_id` bigint(20) unsigned DEFAULT NULL,
  `allowance` decimal(10,2) DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `required_skills` text DEFAULT NULL,
  `duration` varchar(255) DEFAULT NULL,
  `application_question` text DEFAULT NULL,
  `working_arrangement` varchar(30) DEFAULT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `working_hours` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `internship_opportunities_company_id_foreign` (`company_id`),
  KEY `internship_opportunities_training_session_id_foreign` (`training_session_id`),
  CONSTRAINT `internship_opportunities_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `internship_opportunities_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `opportunity_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_opportunity_id` bigint(20) unsigned NOT NULL,
  `previous_status` varchar(255) NOT NULL,
  `new_status` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `opportunity_changes_internship_opportunity_id_foreign` (`internship_opportunity_id`),
  CONSTRAINT `opportunity_changes_internship_opportunity_id_foreign` FOREIGN KEY (`internship_opportunity_id`) REFERENCES `internship_opportunities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `saved_opportunities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `internship_opportunity_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `saved_opportunities_user_id_internship_opportunity_id_unique` (`user_id`,`internship_opportunity_id`),
  KEY `saved_opportunities_internship_opportunity_id_foreign` (`internship_opportunity_id`),
  CONSTRAINT `saved_opportunities_internship_opportunity_id_foreign` FOREIGN KEY (`internship_opportunity_id`) REFERENCES `internship_opportunities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `saved_opportunities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `saved_searches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `label` varchar(80) NOT NULL,
  `filters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`filters`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `saved_searches_user_id_foreign` (`user_id`),
  CONSTRAINT `saved_searches_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_preferences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `show_closed_opportunities` tinyint(1) NOT NULL DEFAULT 1,
  `opportunities_per_page` smallint(5) unsigned NOT NULL DEFAULT 15,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_preferences_user_id_unique` (`user_id`),
  CONSTRAINT `user_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `internship_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `internship_opportunity_id` bigint(20) unsigned NOT NULL,
  `message` text DEFAULT NULL,
  `company_response` varchar(255) NOT NULL DEFAULT 'pending',
  `student_decision` varchar(255) NOT NULL DEFAULT 'pending',
  `admin_decision` varchar(255) NOT NULL DEFAULT 'pending',
  `offer_letter_path` varchar(255) DEFAULT NULL,
  `review_comment` text DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `training_session_id` bigint(20) unsigned DEFAULT NULL,
  `supervisor_id` bigint(20) unsigned DEFAULT NULL,
  `student_resume_id` bigint(20) unsigned DEFAULT NULL,
  `proposed_start` date DEFAULT NULL,
  `proposed_end` date DEFAULT NULL,
  `agreement_path` varchar(255) DEFAULT NULL,
  `academic_decision` varchar(255) NOT NULL DEFAULT 'pending',
  `academic_comment` text DEFAULT NULL,
  `academic_reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `academic_reviewed_at` timestamp NULL DEFAULT NULL,
  `offered_at` timestamp NULL DEFAULT NULL,
  `request_submitted_at` timestamp NULL DEFAULT NULL,
  `offer_source` varchar(20) NOT NULL DEFAULT 'system',
  `placement_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`placement_details`)),
  `acceptance_form_path` varchar(255) DEFAULT NULL,
  `parent_acknowledgement_path` varchar(255) DEFAULT NULL,
  `indemnity_path` varchar(255) DEFAULT NULL,
  `hired_evidence_path` varchar(255) DEFAULT NULL,
  `candidate_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`candidate_snapshot`)),
  `application_answer` text DEFAULT NULL,
  `hr_reviewed_at` timestamp NULL DEFAULT NULL,
  `withdrawn_at` timestamp NULL DEFAULT NULL,
  `offer_due_at` datetime DEFAULT NULL,
  `offer_summary` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`offer_summary`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_opportunity_unique` (`student_id`,`internship_opportunity_id`),
  KEY `internship_applications_internship_opportunity_id_foreign` (`internship_opportunity_id`),
  KEY `internship_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `internship_applications_training_session_id_foreign` (`training_session_id`),
  KEY `internship_applications_supervisor_id_foreign` (`supervisor_id`),
  KEY `internship_applications_student_resume_id_foreign` (`student_resume_id`),
  KEY `internship_applications_academic_reviewed_by_foreign` (`academic_reviewed_by`),
  CONSTRAINT `internship_applications_academic_reviewed_by_foreign` FOREIGN KEY (`academic_reviewed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `internship_applications_internship_opportunity_id_foreign` FOREIGN KEY (`internship_opportunity_id`) REFERENCES `internship_opportunities` (`id`),
  CONSTRAINT `internship_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `internship_applications_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `internship_applications_student_resume_id_foreign` FOREIGN KEY (`student_resume_id`) REFERENCES `student_resumes` (`id`),
  CONSTRAINT `internship_applications_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `internship_applications_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `internship_notices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `internship_opportunity_id` bigint(20) unsigned NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `internship_notices_user_id_foreign` (`user_id`),
  KEY `internship_notices_internship_opportunity_id_foreign` (`internship_opportunity_id`),
  CONSTRAINT `internship_notices_internship_opportunity_id_foreign` FOREIGN KEY (`internship_opportunity_id`) REFERENCES `internship_opportunities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `internship_notices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `internship_placements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_application_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned NOT NULL,
  `supervisor_id` bigint(20) unsigned NOT NULL,
  `training_period` varchar(120) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `lifecycle_status` varchar(255) NOT NULL DEFAULT 'confirmed',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `training_session_id` bigint(20) unsigned DEFAULT NULL,
  `confirmed_by` bigint(20) unsigned DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `internship_placements_internship_application_id_unique` (`internship_application_id`),
  KEY `internship_placements_company_id_foreign` (`company_id`),
  KEY `internship_placements_supervisor_id_foreign` (`supervisor_id`),
  KEY `internship_placements_student_id_training_period_index` (`student_id`,`training_period`),
  KEY `internship_placements_training_session_id_foreign` (`training_session_id`),
  KEY `internship_placements_confirmed_by_foreign` (`confirmed_by`),
  CONSTRAINT `internship_placements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `internship_placements_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `internship_placements_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`),
  CONSTRAINT `internship_placements_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `internship_placements_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `internship_placements_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `workflow_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint(20) unsigned NOT NULL,
  `internship_application_id` bigint(20) unsigned DEFAULT NULL,
  `internship_placement_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `workflow_events_actor_id_foreign` (`actor_id`),
  KEY `workflow_events_internship_application_id_foreign` (`internship_application_id`),
  KEY `workflow_events_internship_placement_id_foreign` (`internship_placement_id`),
  CONSTRAINT `workflow_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `workflow_events_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `workflow_events_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `report_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `supervisor_id` bigint(20) unsigned NOT NULL,
  `training_session_id` bigint(20) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `description` text NOT NULL,
  `due_at` datetime NOT NULL,
  `revision` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `report_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`report_items`)),
  PRIMARY KEY (`id`),
  KEY `report_assignments_supervisor_id_foreign` (`supervisor_id`),
  KEY `report_assignments_training_session_id_foreign` (`training_session_id`),
  CONSTRAINT `report_assignments_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `report_assignments_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `submission_requirements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `kind` varchar(255) NOT NULL,
  `title` varchar(160) NOT NULL,
  `week_start` date DEFAULT NULL,
  `due_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `submission_template_id` bigint(20) unsigned DEFAULT NULL,
  `report_category` varchar(20) DEFAULT NULL,
  `report_assignment_id` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `report_item_key` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `report_recipient_item_unique` (`report_assignment_id`,`internship_placement_id`,`report_item_key`),
  KEY `submission_requirements_internship_placement_id_foreign` (`internship_placement_id`),
  KEY `submission_requirements_created_by_foreign` (`created_by`),
  KEY `submission_requirements_submission_template_id_foreign` (`submission_template_id`),
  CONSTRAINT `submission_requirements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `submission_requirements_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`),
  CONSTRAINT `submission_requirements_report_assignment_id_foreign` FOREIGN KEY (`report_assignment_id`) REFERENCES `report_assignments` (`id`),
  CONSTRAINT `submission_requirements_submission_template_id_foreign` FOREIGN KEY (`submission_template_id`) REFERENCES `submission_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `report_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `submission_requirement_id` bigint(20) unsigned NOT NULL,
  `sender_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned NOT NULL,
  `kind` varchar(20) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `report_messages_sender_id_foreign` (`sender_id`),
  KEY `report_messages_recipient_id_foreign` (`recipient_id`),
  KEY `report_messages_submission_requirement_id_id_index` (`submission_requirement_id`,`id`),
  CONSTRAINT `report_messages_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`),
  CONSTRAINT `report_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  CONSTRAINT `report_messages_submission_requirement_id_foreign` FOREIGN KEY (`submission_requirement_id`) REFERENCES `submission_requirements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `progress_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned NOT NULL,
  `submission_requirement_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(255) NOT NULL,
  `week_start` date DEFAULT NULL,
  `title` varchar(160) NOT NULL,
  `activities` text DEFAULT NULL,
  `tasks` text DEFAULT NULL,
  `learning` text DEFAULT NULL,
  `challenges` text DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `submitted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `company_verification` varchar(255) NOT NULL DEFAULT 'pending',
  `report_category` varchar(255) DEFAULT NULL,
  `original_name` varchar(200) DEFAULT NULL,
  `edit_revision` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `placement_week_unique` (`internship_placement_id`,`kind`,`week_start`),
  UNIQUE KEY `progress_submissions_submission_requirement_id_unique` (`submission_requirement_id`),
  CONSTRAINT `progress_submissions_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`),
  CONSTRAINT `progress_submissions_submission_requirement_id_foreign` FOREIGN KEY (`submission_requirement_id`) REFERENCES `submission_requirements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `submission_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `progress_submission_id` bigint(20) unsigned NOT NULL,
  `revision` int(10) unsigned NOT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`content`)),
  `document_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL,
  `original_name` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `submission_versions_progress_submission_id_revision_unique` (`progress_submission_id`,`revision`),
  CONSTRAINT `submission_versions_progress_submission_id_foreign` FOREIGN KEY (`progress_submission_id`) REFERENCES `progress_submissions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `submission_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `submission_version_id` bigint(20) unsigned NOT NULL,
  `reviewer_id` bigint(20) unsigned NOT NULL,
  `decision` varchar(255) NOT NULL,
  `feedback` text NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `submission_reviews_submission_version_id_foreign` (`submission_version_id`),
  KEY `submission_reviews_reviewer_id_foreign` (`reviewer_id`),
  CONSTRAINT `submission_reviews_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `submission_reviews_submission_version_id_foreign` FOREIGN KEY (`submission_version_id`) REFERENCES `submission_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `submission_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `progress_submission_id` bigint(20) unsigned NOT NULL,
  `report_section` varchar(20) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `submission_attachments_progress_submission_id_foreign` (`progress_submission_id`),
  CONSTRAINT `submission_attachments_progress_submission_id_foreign` FOREIGN KEY (`progress_submission_id`) REFERENCES `progress_submissions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `submission_version_attachments` (
  `submission_version_id` bigint(20) unsigned NOT NULL,
  `submission_attachment_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`submission_version_id`,`submission_attachment_id`),
  KEY `submission_version_attachments_submission_attachment_id_foreign` (`submission_attachment_id`),
  CONSTRAINT `submission_version_attachments_submission_attachment_id_foreign` FOREIGN KEY (`submission_attachment_id`) REFERENCES `submission_attachments` (`id`),
  CONSTRAINT `submission_version_attachments_submission_version_id_foreign` FOREIGN KEY (`submission_version_id`) REFERENCES `submission_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `application_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_application_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `kind` varchar(255) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `original_name` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `application_documents_internship_application_id_foreign` (`internship_application_id`),
  KEY `application_documents_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `application_documents_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`),
  CONSTRAINT `application_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `record_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint(20) unsigned NOT NULL,
  `record_type` varchar(255) NOT NULL,
  `record_id` bigint(20) unsigned NOT NULL,
  `before_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`before_values`)),
  `after_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`after_values`)),
  `reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `record_changes_actor_id_foreign` (`actor_id`),
  CONSTRAINT `record_changes_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `logbook_verifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `submission_version_id` bigint(20) unsigned NOT NULL,
  `reviewer_id` bigint(20) unsigned NOT NULL,
  `decision` varchar(255) NOT NULL,
  `feedback` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `logbook_verifications_submission_version_id_unique` (`submission_version_id`),
  KEY `logbook_verifications_reviewer_id_foreign` (`reviewer_id`),
  CONSTRAINT `logbook_verifications_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `logbook_verifications_submission_version_id_foreign` FOREIGN KEY (`submission_version_id`) REFERENCES `submission_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned NOT NULL,
  `attended_on` date NOT NULL,
  `status` varchar(255) NOT NULL,
  `starts_at` varchar(5) DEFAULT NULL,
  `ends_at` varchar(5) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `verification` varchar(255) NOT NULL DEFAULT 'pending',
  `verification_comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_records_internship_placement_id_attended_on_unique` (`internship_placement_id`,`attended_on`),
  CONSTRAINT `attendance_records_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `leave_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `reason` text NOT NULL,
  `decision` varchar(255) NOT NULL DEFAULT 'pending',
  `decision_comment` text DEFAULT NULL,
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `leave_requests_internship_placement_id_foreign` (`internship_placement_id`),
  KEY `leave_requests_decided_by_foreign` (`decided_by`),
  CONSTRAINT `leave_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  CONSTRAINT `leave_requests_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supervision_meetings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned DEFAULT NULL,
  `internship_application_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `kind` varchar(255) NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `location` varchar(500) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'scheduled',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `method` varchar(255) DEFAULT NULL,
  `student_reply` varchar(255) DEFAULT NULL,
  `reply_note` text DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supervision_meetings_internship_placement_id_foreign` (`internship_placement_id`),
  KEY `supervision_meetings_internship_application_id_foreign` (`internship_application_id`),
  KEY `supervision_meetings_created_by_foreign` (`created_by`),
  CONSTRAINT `supervision_meetings_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `supervision_meetings_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`),
  CONSTRAINT `supervision_meetings_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `placement_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned NOT NULL,
  `sender_id` bigint(20) unsigned NOT NULL,
  `channel` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `placement_messages_internship_placement_id_foreign` (`internship_placement_id`),
  KEY `placement_messages_sender_id_foreign` (`sender_id`),
  CONSTRAINT `placement_messages_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`),
  CONSTRAINT `placement_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `application_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_application_id` bigint(20) unsigned NOT NULL,
  `sender_id` bigint(20) unsigned NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `application_messages_internship_application_id_foreign` (`internship_application_id`),
  KEY `application_messages_sender_id_foreign` (`sender_id`),
  CONSTRAINT `application_messages_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`),
  CONSTRAINT `application_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `talent_invitations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_opportunity_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `talent_invitations_internship_opportunity_id_student_id_unique` (`internship_opportunity_id`,`student_id`),
  KEY `talent_invitations_student_id_foreign` (`student_id`),
  CONSTRAINT `talent_invitations_internship_opportunity_id_foreign` FOREIGN KEY (`internship_opportunity_id`) REFERENCES `internship_opportunities` (`id`),
  CONSTRAINT `talent_invitations_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `interview_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_application_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `method` varchar(30) NOT NULL,
  `location` varchar(500) NOT NULL,
  `instructions` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'offered',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `interview_slots_internship_application_id_foreign` (`internship_application_id`),
  KEY `interview_slots_created_by_foreign` (`created_by`),
  CONSTRAINT `interview_slots_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `interview_slots_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `recruitment_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_application_id` bigint(20) unsigned NOT NULL,
  `author_id` bigint(20) unsigned NOT NULL,
  `kind` varchar(30) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `recruitment_notes_internship_application_id_foreign` (`internship_application_id`),
  KEY `recruitment_notes_author_id_foreign` (`author_id`),
  CONSTRAINT `recruitment_notes_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`),
  CONSTRAINT `recruitment_notes_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `offer_deadline_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_application_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned NOT NULL,
  `previous_due_at` datetime DEFAULT NULL,
  `due_at` datetime NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `offer_deadline_events_internship_application_id_foreign` (`internship_application_id`),
  KEY `offer_deadline_events_actor_id_foreign` (`actor_id`),
  CONSTRAINT `offer_deadline_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `offer_deadline_events_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `offer_reminders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_application_id` bigint(20) unsigned NOT NULL,
  `due_at` datetime NOT NULL,
  `kind` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offer_reminder_once` (`internship_application_id`,`due_at`,`kind`),
  CONSTRAINT `offer_reminders_internship_application_id_foreign` FOREIGN KEY (`internship_application_id`) REFERENCES `internship_applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `support_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `category` varchar(40) NOT NULL,
  `subject` varchar(160) NOT NULL,
  `body` text NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  PRIMARY KEY (`id`),
  KEY `support_tickets_user_id_foreign` (`user_id`),
  CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `support_replies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `support_ticket_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `body` text NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_replies_support_ticket_id_foreign` (`support_ticket_id`),
  KEY `support_replies_user_id_foreign` (`user_id`),
  CONSTRAINT `support_replies_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_replies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `announcements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_by` bigint(20) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `body` text NOT NULL,
  `audience` varchar(255) NOT NULL DEFAULT 'all',
  `faculty` varchar(255) DEFAULT NULL,
  `branch` varchar(255) DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `announcements_created_by_foreign` (`created_by`),
  CONSTRAINT `announcements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `route_name` varchar(255) NOT NULL,
  `record_id` bigint(20) unsigned DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_alerts_user_id_foreign` (`user_id`),
  KEY `user_alerts_actor_id_foreign` (`actor_id`),
  CONSTRAINT `user_alerts_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `user_alerts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `assessment_schemes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `training_session_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `academic_weight` int(10) unsigned DEFAULT NULL,
  `company_weight` int(10) unsigned DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `supervisor_only` tinyint(1) NOT NULL DEFAULT 0,
  `scoring_method` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `point_based` tinyint(1) NOT NULL DEFAULT 0,
  `publication_number` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessment_schemes_training_session_id_foreign` (`training_session_id`),
  CONSTRAINT `assessment_schemes_training_session_id_foreign` FOREIGN KEY (`training_session_id`) REFERENCES `training_sessions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `assessment_criteria` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_scheme_id` bigint(20) unsigned NOT NULL,
  `reviewer_type` varchar(255) NOT NULL,
  `label` varchar(160) NOT NULL,
  `weight` int(10) unsigned NOT NULL,
  `maximum_score` int(10) unsigned DEFAULT NULL,
  `rating_options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`rating_options`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `description` text DEFAULT NULL,
  `position` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `assessment_criteria_assessment_scheme_id_foreign` (`assessment_scheme_id`),
  CONSTRAINT `assessment_criteria_assessment_scheme_id_foreign` FOREIGN KEY (`assessment_scheme_id`) REFERENCES `assessment_schemes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `internship_evaluations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned NOT NULL,
  `assessment_scheme_id` bigint(20) unsigned NOT NULL,
  `reviewer_id` bigint(20) unsigned NOT NULL,
  `reviewer_type` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `scores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`scores`)),
  `feedback` text DEFAULT NULL,
  `score_micros` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `criterion_comments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`criterion_comments`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_placement_type_unique` (`internship_placement_id`,`reviewer_type`),
  KEY `internship_evaluations_assessment_scheme_id_foreign` (`assessment_scheme_id`),
  KEY `internship_evaluations_reviewer_id_foreign` (`reviewer_id`),
  CONSTRAINT `internship_evaluations_assessment_scheme_id_foreign` FOREIGN KEY (`assessment_scheme_id`) REFERENCES `assessment_schemes` (`id`),
  CONSTRAINT `internship_evaluations_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`),
  CONSTRAINT `internship_evaluations_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `evaluation_revisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_evaluation_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned NOT NULL,
  `scores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`scores`)),
  `feedback` text DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `criterion_comments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`criterion_comments`)),
  PRIMARY KEY (`id`),
  KEY `evaluation_revisions_internship_evaluation_id_foreign` (`internship_evaluation_id`),
  KEY `evaluation_revisions_actor_id_foreign` (`actor_id`),
  CONSTRAINT `evaluation_revisions_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `evaluation_revisions_internship_evaluation_id_foreign` FOREIGN KEY (`internship_evaluation_id`) REFERENCES `internship_evaluations` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `assessment_results` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `internship_placement_id` bigint(20) unsigned NOT NULL,
  `assessment_scheme_id` bigint(20) unsigned NOT NULL,
  `score_hundredths` int(10) unsigned NOT NULL,
  `finalised_by` bigint(20) unsigned NOT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assessment_results_internship_placement_id_unique` (`internship_placement_id`),
  KEY `assessment_results_assessment_scheme_id_foreign` (`assessment_scheme_id`),
  KEY `assessment_results_finalised_by_foreign` (`finalised_by`),
  CONSTRAINT `assessment_results_assessment_scheme_id_foreign` FOREIGN KEY (`assessment_scheme_id`) REFERENCES `assessment_schemes` (`id`),
  CONSTRAINT `assessment_results_finalised_by_foreign` FOREIGN KEY (`finalised_by`) REFERENCES `users` (`id`),
  CONSTRAINT `assessment_results_internship_placement_id_foreign` FOREIGN KEY (`internship_placement_id`) REFERENCES `internship_placements` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `report_runs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `type` varchar(255) NOT NULL,
  `filters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`filters`)),
  `row_count` int(10) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `report_runs_user_id_foreign` (`user_id`),
  CONSTRAINT `report_runs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `users` ADD CONSTRAINT `users_talent_resume_id_foreign` FOREIGN KEY (`talent_resume_id`) REFERENCES `student_resumes` (`id`) ON DELETE SET NULL;

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO migrations (migration, batch) VALUES ('0001_01_01_000000_create_users_table', 1);
INSERT INTO migrations (migration, batch) VALUES ('0001_01_01_000001_create_cache_table', 1);
INSERT INTO migrations (migration, batch) VALUES ('0001_01_01_000002_create_jobs_table', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_26_000001_add_account_roles_and_status', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_28_000001_add_phone_and_email_codes', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_28_000002_update_account_roles_and_track_creators', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_29_000001_add_profile_photo_path_to_users', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_29_000002_add_student_id_to_users', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_29_000003_add_faculty_and_branch_to_users', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_30_000001_create_internship_workflow', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_30_000002_extend_role_workflows', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_11_30_000003_add_submission_templates', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_02_000001_expand_placement_period_label', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_05_000001_add_student_saved_items', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_05_000002_refine_student_internship_workflow', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_05_000003_add_student_cohort', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_05_000004_extend_portal_workflows', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_06_000001_add_original_name_to_student_resumes', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_07_000001_extend_recruitment', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_07_000002_add_recruitment_tools', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_08_000001_add_support_attachments', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_10_000001_add_opportunity_working_hours', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_11_000001_retire_cohort_application_deadline', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_11_000002_preserve_document_original_names', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_11_000003_add_requirement_report_category', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_11_000004_add_combined_report_assignments', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_11_000005_allow_direct_rubric_evaluations', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_11_000006_add_evaluation_criterion_comments', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_11_000007_add_report_assignment_items', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_12_000001_create_report_messages', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_12_000002_add_notification_actor', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_12_000003_add_registration_verification_policy', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_12_000004_create_pending_registrations', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_12_13_000001_create_student_cohort_expiries', 1);

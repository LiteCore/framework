<?php

	class ent_session {
		public $data = [];
		public $previous = [];

		public function __construct() {
			// Populate data from the database schema for the sessions table.
			// On tables that don't exist yet (fresh install), fall back to an
			// empty array so the autoloader can resolve the class.
			try {
				if (class_exists('database') && method_exists('database', 'schema')) {
					foreach (database::schema(DB_PREFIX .'sessions') as $field) {
						$this->data[$field['Field']] = database::create_variable($field['Type']);
					}
				}
			} catch (Throwable $e) {
				// Database not yet reachable — leave $data empty; session::reset()
				// will populate fields as needed.
			}
		}
	}

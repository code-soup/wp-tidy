<?php

declare(strict_types=1);

namespace CodeSoup\Wp_Tidy\Plugin_Mods\Action_Scheduler;

use CodeSoup\Wp_Tidy\Config;
use CodeSoup\Wp_Tidy\Contract\Tweak_Interface;

final class Action_Scheduler_Cleanup implements Tweak_Interface {

	private Config $config;

	public static function id(): string {
		return 'plugin_mods.action_scheduler.cleanup';
	}

	public function register( Config $config ): void {
		if ( ! $config->enabled( self::id() ) ) {
			return;
		}
		$this->config = $config;
		$hook         = $this->hookName();
		add_action( $hook, array( $this, 'runCleanup' ) );
		add_action( 'init', array( $this, 'schedule' ), 20 );
	}

	public function schedule(): void {
		if ( ! function_exists( 'as_has_scheduled_action' ) || ! function_exists( 'as_schedule_recurring_action' ) ) {
			return;
		}
		$hook = $this->hookName();
		if ( ! as_has_scheduled_action( $hook ) ) {
			as_schedule_recurring_action( time(), DAY_IN_SECONDS, $hook, array(), 'wp-tidy', true );
		}
	}

	public function runCleanup(): void {
		global $wpdb;

		if ( ! isset( $wpdb->actionscheduler_actions, $wpdb->actionscheduler_logs, $wpdb->actionscheduler_claims ) ) {
			return;
		}

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $this->retentionDays() * DAY_IN_SECONDS ) );

		$old_action_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT a.action_id
				FROM {$wpdb->actionscheduler_actions} a
				LEFT JOIN {$wpdb->actionscheduler_logs} l ON a.action_id = l.action_id
				WHERE a.status IN ('complete', 'failed', 'canceled')
				GROUP BY a.action_id
				HAVING MAX(l.log_date_gmt) < %s",
				$cutoff
			)
		);

		if ( ! empty( $old_action_ids ) ) {
			$this->deleteByIds( $wpdb->actionscheduler_logs, 'action_id', $old_action_ids );
			$this->deleteActionClaims( $old_action_ids );
			$this->deleteByIds( $wpdb->actionscheduler_actions, 'action_id', $old_action_ids );
		}

		$wpdb->query(
			"DELETE al FROM {$wpdb->actionscheduler_logs} al
			LEFT JOIN {$wpdb->actionscheduler_actions} a ON al.action_id = a.action_id
			WHERE a.action_id IS NULL"
		);

		$wpdb->query(
			"DELETE ac FROM {$wpdb->actionscheduler_claims} ac
			LEFT JOIN {$wpdb->actionscheduler_actions} a ON ac.claim_id = a.claim_id
			WHERE a.action_id IS NULL"
		);
	}

	private function hookName(): string {
		$hook = $this->config->get( 'plugin_mods.action_scheduler.hook', 'wp_tidy_action_scheduler_cleanup' );
		return is_string( $hook ) && '' !== $hook ? $hook : 'wp_tidy_action_scheduler_cleanup';
	}

	private function retentionDays(): int {
		$days = $this->config->get( 'plugin_mods.action_scheduler.retention_days', 7 );
		return is_numeric( $days ) ? max( 1, (int) $days ) : 7;
	}

	/**
	 * @param list<int|string> $ids
	 */
	private function deleteByIds( string $table, string $column, array $ids ): void {
		global $wpdb;
		if ( array() === $ids ) {
			return;
		}
		$ids             = array_map( 'intval', $ids );
		$ids_placeholder = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE {$column} IN ($ids_placeholder)",
				...$ids
			)
		);
	}

	/**
	 * @param list<int|string> $action_ids
	 */
	private function deleteActionClaims( array $action_ids ): void {
		global $wpdb;
		$ids             = array_map( 'intval', $action_ids );
		$ids_placeholder = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->actionscheduler_claims}
				WHERE claim_id IN (
					SELECT claim_id FROM {$wpdb->actionscheduler_actions}
					WHERE action_id IN ($ids_placeholder)
				)",
				...$ids
			)
		);
	}
}
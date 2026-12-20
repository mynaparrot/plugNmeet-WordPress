<?php
/**
 * Renders the AI session summary section of the artifact details page.
 *
 * @package    Plugnmeet
 * @subpackage Plugnmeet/admin/partials
 */

if ( ! defined( 'PLUGNMEET_BASE_NAME' ) ) {
    die;
}

$ai      = $context['ai_summary'];
$ai_rows = array(
        __( 'Agent', 'plugnmeet' )               => $ai['agent_name'],
        __( 'Topic', 'plugnmeet' )               => $ai['topic'],
        __( 'Started at', 'plugnmeet' )          => $ai['started_at'],
        __( 'Ended at', 'plugnmeet' )            => $ai['ended_at'],
        __( 'End reason', 'plugnmeet' )          => $ai['end_reason'],
        __( 'Off-topic redirects', 'plugnmeet' ) => $ai['off_topic_redirects'],
);
$ai_stats = array(
        array(
                'label' => __( 'Duration', 'plugnmeet' ),
                'value' => 0 < $ai['duration_minutes'] ? sprintf( __( '%d min', 'plugnmeet' ), $ai['duration_minutes'] ) : __( '—', 'plugnmeet' ),
        ),
        array( 'label' => __( 'Turns', 'plugnmeet' ), 'value' => (int) $ai['turn_count'] ),
        array( 'label' => __( 'Total tokens', 'plugnmeet' ), 'value' => number_format_i18n( $ai['total_tokens'] ) ),
        array( 'label' => __( 'Total cost', 'plugnmeet' ), 'value' => $ai['estimated_cost'] ),
);
$ai_groups = array(
        array( 'label' => __( 'Concepts mastered', 'plugnmeet' ), 'items' => $ai['concepts_mastered'], 'class' => 'pnm-badge-success' ),
        array( 'label' => __( 'Concepts practiced', 'plugnmeet' ), 'items' => $ai['concepts_practiced'], 'class' => 'pnm-badge-info' ),
        array( 'label' => __( 'Struggled with', 'plugnmeet' ), 'items' => $ai['struggled_with'], 'class' => 'pnm-badge-warning' ),
        array( 'label' => __( 'Key terms', 'plugnmeet' ), 'items' => $ai['vocabulary'], 'class' => 'pnm-badge-neutral' ),
);
?>
<h2 class="ai-session-summary-header"><?php echo __( 'AI Session Report', 'plugnmeet' ); ?></h2>

<div class="pnm-ai-report">
    <div class="pnm-ai-report-summary">
        <div>
            <h3 class="pnm-ai-report-name"><?php echo esc_html( $ai['student_name'] ); ?></h3>
            <?php if ( '' !== $ai['ex_user_id'] ) : ?>
                <p class="pnm-ai-report-meta"><?php echo esc_html( sprintf( __( 'User ID: %s', 'plugnmeet' ), $ai['ex_user_id'] ) ); ?></p>
            <?php endif; ?>
            <?php if ( '' !== $ai['participation_level'] ) : ?>
                <p class="pnm-ai-report-meta"><?php echo esc_html( sprintf( __( 'Participation: %s', 'plugnmeet' ), $ai['participation_level'] ) ); ?></p>
            <?php endif; ?>
        </div>
        <div class="pnm-ai-report-score">
            <span class="pnm-ai-report-score-value"><?php echo (int) $ai['overall_score']; ?></span>
            <span class="pnm-ai-report-score-label"><?php echo __( 'Overall score', 'plugnmeet' ); ?></span>
            <?php if ( '' !== $ai['mastery_level'] ) : ?>
                <span class="pnm-badge <?php echo esc_attr( $ai['mastery_badge_class'] ); ?>"><?php echo esc_html( $ai['mastery_level'] ); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="pnm-ai-report-stats">
        <?php foreach ( $ai_stats as $ai_stat ) : ?>
            <div class="pnm-ai-report-stat">
                <span class="pnm-ai-report-stat-value"><?php echo esc_html( $ai_stat['value'] ); ?></span>
                <span class="pnm-ai-report-stat-label"><?php echo esc_html( $ai_stat['label'] ); ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <table class="form-table pnm-ai-report-details">
        <tbody>
        <?php foreach ( $ai_rows as $label => $value ) : ?>
            <?php if ( '' !== trim( (string) $value ) ) : ?>
                <tr>
                    <th scope="row"><?php echo esc_html( $label ); ?></th>
                    <td><?php echo esc_html( $value ); ?></td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ( '' !== $ai['narrative_summary'] ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Narrative summary', 'plugnmeet' ); ?></h3>
        <p class="pnm-ai-report-text"><?php echo nl2br( esc_html( $ai['narrative_summary'] ) ); ?></p>
    <?php endif; ?>

    <?php if ( '' !== $ai['rubric_notes'] ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Rubric notes', 'plugnmeet' ); ?></h3>
        <p class="pnm-ai-report-text"><?php echo nl2br( esc_html( $ai['rubric_notes'] ) ); ?></p>
    <?php endif; ?>

    <?php foreach ( $ai_groups as $ai_group ) : ?>
        <?php if ( ! empty( $ai_group['items'] ) ) : ?>
            <div class="pnm-ai-report-badges">
                <span class="pnm-ai-report-badges-label"><?php echo esc_html( $ai_group['label'] ); ?></span>
                <?php foreach ( $ai_group['items'] as $ai_item ) : ?>
                    <span class="pnm-badge <?php echo esc_attr( $ai_group['class'] ); ?>"><?php echo esc_html( $ai_item ); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if ( ! empty( $ai['has_quiz'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Quiz evaluation', 'plugnmeet' ); ?></h3>
        <p class="pnm-ai-report-text">
            <?php
            echo esc_html( sprintf(
                    __( 'Quizzes: %1$d · Correct answers: %2$d · Accuracy: %3$d%%', 'plugnmeet' ),
                    $ai['quiz_total'],
                    $ai['quiz_correct'],
                    $ai['quiz_accuracy']
            ) );
            ?>
        </p>
        <?php if ( ! empty( $ai['quiz_questions'] ) ) : ?>
            <table class="wp-list-table widefat striped pnm-ai-report-table">
                <thead>
                <tr>
                    <th><?php echo __( 'Question', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Correct option', 'plugnmeet' ); ?></th>
                    <th class="pnm-ai-report-center"><?php echo __( 'Votes', 'plugnmeet' ); ?></th>
                    <th class="pnm-ai-report-center"><?php echo __( 'Correct votes', 'plugnmeet' ); ?></th>
                    <th class="pnm-ai-report-center"><?php echo __( 'Passed', 'plugnmeet' ); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ( $ai['quiz_questions'] as $ai_question ) : ?>
                    <tr>
                        <td><?php echo esc_html( $ai_question['question'] ); ?></td>
                        <td><?php echo esc_html( $ai_question['correct_option'] ); ?></td>
                        <td class="pnm-ai-report-center"><?php echo (int) $ai_question['total_votes']; ?></td>
                        <td class="pnm-ai-report-center"><?php echo (int) $ai_question['correct_votes']; ?></td>
                        <td class="pnm-ai-report-center">
                            <?php if ( $ai_question['passed'] ) : ?>
                                <span class="pnm-badge pnm-badge-success"><?php echo __( 'Yes', 'plugnmeet' ); ?></span>
                            <?php else : ?>
                                <span class="pnm-badge pnm-badge-danger"><?php echo __( 'No', 'plugnmeet' ); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_speech_evaluation'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Speech evaluation', 'plugnmeet' ); ?></h3>
        <p class="pnm-ai-report-text">
            <?php
            echo esc_html( sprintf(
                    __( 'Evaluations: %1$d · Average pronunciation score: %2$d', 'plugnmeet' ),
                    $ai['speech_total_evaluations'],
                    $ai['speech_average_score']
            ) );
            ?>
            <?php if ( '' !== $ai['speech_overall_verdict'] ) : ?>
                <span class="pnm-badge <?php echo esc_attr( $ai['speech_verdict_badge_class'] ); ?>"><?php echo esc_html( $ai['speech_overall_verdict'] ); ?></span>
            <?php endif; ?>
        </p>
        <?php if ( ! empty( $ai['speech_languages'] ) ) : ?>
            <div class="pnm-ai-report-badges">
                <span class="pnm-ai-report-badges-label"><?php echo __( 'Languages', 'plugnmeet' ); ?></span>
                <?php foreach ( $ai['speech_languages'] as $ai_language ) : ?>
                    <span class="pnm-badge pnm-badge-neutral"><?php echo esc_html( $ai_language ); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ( ! empty( $ai['has_speech_recurring_issues'] ) ) : ?>
            <table class="wp-list-table widefat striped pnm-ai-report-table">
                <thead>
                <tr>
                    <th><?php echo __( 'Segment', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Heard', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Expected', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Tip', 'plugnmeet' ); ?></th>
                    <th class="pnm-ai-report-center"><?php echo __( 'Occurrences', 'plugnmeet' ); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ( $ai['speech_recurring_issues'] as $ai_issue ) : ?>
                    <tr>
                        <td><?php echo esc_html( $ai_issue['segment'] ); ?></td>
                        <td><?php echo esc_html( $ai_issue['heard'] ); ?></td>
                        <td><?php echo esc_html( $ai_issue['expected'] ); ?></td>
                        <td><?php echo esc_html( $ai_issue['tip'] ); ?></td>
                        <td class="pnm-ai-report-center"><?php echo (int) $ai_issue['occurrences']; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <?php if ( ! empty( $ai['has_speech_attempts'] ) ) : ?>
            <table class="wp-list-table widefat striped pnm-ai-report-table">
                <thead>
                <tr>
                    <th><?php echo __( 'Student', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Language', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Expected text', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Phonetic heard', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Intended text', 'plugnmeet' ); ?></th>
                    <th class="pnm-ai-report-center"><?php echo __( 'Score', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Verdict', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Notes', 'plugnmeet' ); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ( $ai['speech_attempts'] as $ai_attempt ) : ?>
                    <tr>
                        <td><?php echo esc_html( $ai_attempt['name'] ); ?></td>
                        <td><?php echo esc_html( $ai_attempt['language'] ); ?></td>
                        <td><?php echo esc_html( $ai_attempt['expected_text'] ); ?></td>
                        <td><?php echo esc_html( $ai_attempt['phonetic_heard'] ); ?></td>
                        <td><?php echo esc_html( $ai_attempt['intended_text'] ); ?></td>
                        <td class="pnm-ai-report-center"><?php echo (int) $ai_attempt['pronunciation_score']; ?></td>
                        <td>
                            <?php if ( '' !== $ai_attempt['verdict'] ) : ?>
                                <span class="pnm-badge <?php echo esc_attr( $ai_attempt['verdict_badge_class'] ); ?>"><?php echo esc_html( $ai_attempt['verdict'] ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php foreach ( $ai_attempt['pronunciation_issues'] as $ai_issue ) : ?>
                                <div>
                                    <?php echo esc_html( $ai_issue['segment'] ); ?>
                                    (<?php echo esc_html( $ai_issue['heard'] ); ?> &rarr; <?php echo esc_html( $ai_issue['expected'] ); ?>):
                                    <?php echo esc_html( $ai_issue['tip'] ); ?>
                                </div>
                            <?php endforeach; ?>
                            <?php foreach ( $ai_attempt['grammar_issues'] as $ai_grammar ) : ?>
                                <div><?php echo esc_html( $ai_grammar ); ?></div>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_progress_log'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Progress log', 'plugnmeet' ); ?></h3>
        <table class="wp-list-table widefat striped pnm-ai-report-table">
            <thead>
            <tr>
                <th><?php echo __( 'Concept', 'plugnmeet' ); ?></th>
                <th><?php echo __( 'Status', 'plugnmeet' ); ?></th>
                <th><?php echo __( 'Notes', 'plugnmeet' ); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ( $ai['progress_log'] as $ai_entry ) : ?>
                <tr>
                    <td><?php echo esc_html( $ai_entry['concept'] ); ?></td>
                    <td><?php echo esc_html( $ai_entry['status'] ); ?></td>
                    <td><?php echo esc_html( $ai_entry['notes'] ); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_workspace'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Workspace activity', 'plugnmeet' ); ?></h3>
        <div class="pnm-ai-report-badges">
            <span class="pnm-ai-report-badges-label"><?php echo __( 'Whiteboard', 'plugnmeet' ); ?></span>
            <span class="pnm-badge <?php echo $ai['whiteboard_used'] ? 'pnm-badge-success' : 'pnm-badge-neutral'; ?>">
                <?php echo $ai['whiteboard_used'] ? __( 'Used', 'plugnmeet' ) : __( 'Not used', 'plugnmeet' ); ?>
            </span>
            <span class="pnm-ai-report-badges-label"><?php echo __( 'Notepad', 'plugnmeet' ); ?></span>
            <span class="pnm-badge <?php echo $ai['notepad_used'] ? 'pnm-badge-success' : 'pnm-badge-neutral'; ?>">
                <?php echo $ai['notepad_used'] ? __( 'Used', 'plugnmeet' ) : __( 'Not used', 'plugnmeet' ); ?>
            </span>
            <?php foreach ( $ai['tools_used'] as $ai_tool ) : ?>
                <span class="pnm-badge pnm-badge-info">
                    <?php echo esc_html( sprintf( '%1$s (%2$d)', $ai_tool['name'], $ai_tool['count'] ) ); ?>
                </span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_what_was_covered'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'What was covered', 'plugnmeet' ); ?></h3>
        <div class="pnm-ai-report-badges">
            <?php foreach ( $ai['what_was_covered'] as $ai_covered ) : ?>
                <span class="pnm-badge pnm-badge-info"><?php echo esc_html( $ai_covered ); ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_completed_activities'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Completed activities', 'plugnmeet' ); ?></h3>
        <table class="wp-list-table widefat striped pnm-ai-report-table">
            <thead>
            <tr>
                <th><?php echo __( 'Title', 'plugnmeet' ); ?></th>
                <th><?php echo __( 'Surface', 'plugnmeet' ); ?></th>
                <th><?php echo __( 'AI did', 'plugnmeet' ); ?></th>
                <th><?php echo __( 'Student did', 'plugnmeet' ); ?></th>
                <th><?php echo __( 'Outcome', 'plugnmeet' ); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ( $ai['completed_activities'] as $ai_activity ) : ?>
                <tr>
                    <td><?php echo esc_html( $ai_activity['title'] ); ?></td>
                    <td><?php echo esc_html( $ai_activity['surface'] ); ?></td>
                    <td><?php echo nl2br( esc_html( $ai_activity['what_agent_did'] ) ); ?></td>
                    <td><?php echo nl2br( esc_html( $ai_activity['what_participant_did'] ) ); ?></td>
                    <td><?php echo nl2br( esc_html( $ai_activity['outcome'] ) ); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_stopping_point'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Where the session stopped', 'plugnmeet' ); ?></h3>
        <?php if ( '' !== $ai['last_completed_activity'] ) : ?>
            <p class="pnm-ai-report-text"><strong><?php echo __( 'Last completed activity', 'plugnmeet' ); ?>:</strong> <?php echo esc_html( $ai['last_completed_activity'] ); ?></p>
        <?php endif; ?>
        <?php if ( '' !== $ai['active_activity_at_stop'] ) : ?>
            <p class="pnm-ai-report-text"><strong><?php echo __( 'Active activity at stop', 'plugnmeet' ); ?>:</strong> <?php echo esc_html( $ai['active_activity_at_stop'] ); ?></p>
        <?php endif; ?>
        <?php if ( '' !== $ai['exact_stopping_point'] ) : ?>
            <p class="pnm-ai-report-text"><strong><?php echo __( 'Exact stopping point', 'plugnmeet' ); ?>:</strong> <?php echo nl2br( esc_html( $ai['exact_stopping_point'] ) ); ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_open_loops'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Open questions and loops', 'plugnmeet' ); ?></h3>
        <?php if ( ! empty( $ai['has_open_questions_or_loops'] ) ) : ?>
            <div class="pnm-ai-report-badges">
                <?php foreach ( $ai['open_questions_or_loops'] as $ai_loop ) : ?>
                    <span class="pnm-badge pnm-badge-neutral"><?php echo esc_html( $ai_loop ); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ( ! empty( $ai['has_unfinished_subtopics'] ) ) : ?>
            <div class="pnm-ai-report-badges">
                <span class="pnm-ai-report-badges-label"><?php echo __( 'Unfinished subtopics', 'plugnmeet' ); ?></span>
                <?php foreach ( $ai['unfinished_subtopics'] as $ai_subtopic ) : ?>
                    <span class="pnm-badge pnm-badge-warning"><?php echo esc_html( $ai_subtopic ); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_next_session'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Next session plan', 'plugnmeet' ); ?></h3>
        <?php if ( '' !== $ai['next_session_focus'] ) : ?>
            <p class="pnm-ai-report-text"><strong><?php echo __( 'Focus', 'plugnmeet' ); ?>:</strong> <?php echo nl2br( esc_html( $ai['next_session_focus'] ) ); ?></p>
        <?php endif; ?>
        <?php if ( '' !== $ai['recommended_warm_up'] ) : ?>
            <p class="pnm-ai-report-text"><strong><?php echo __( 'Warm up', 'plugnmeet' ); ?>:</strong> <?php echo nl2br( esc_html( $ai['recommended_warm_up'] ) ); ?></p>
        <?php endif; ?>
        <?php if ( '' !== $ai['next_concrete_action'] ) : ?>
            <p class="pnm-ai-report-text"><strong><?php echo __( 'Next concrete action', 'plugnmeet' ); ?>:</strong> <?php echo nl2br( esc_html( $ai['next_concrete_action'] ) ); ?></p>
        <?php endif; ?>
        <?php if ( ! empty( $ai['has_next_step_success_criteria'] ) ) : ?>
            <div class="pnm-ai-report-badges">
                <span class="pnm-ai-report-badges-label"><?php echo __( 'Success criteria', 'plugnmeet' ); ?></span>
                <?php foreach ( $ai['next_step_success_criteria'] as $ai_criteria ) : ?>
                    <span class="pnm-badge pnm-badge-success"><?php echo esc_html( $ai_criteria ); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ( ! empty( $ai['has_next_session_plan'] ) ) : ?>
            <table class="wp-list-table widefat striped pnm-ai-report-table">
                <thead>
                <tr>
                    <th class="pnm-ai-report-center"><?php echo __( 'Order', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Objective', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Activity', 'plugnmeet' ); ?></th>
                    <th><?php echo __( 'Success criteria', 'plugnmeet' ); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ( $ai['next_session_plan'] as $ai_step ) : ?>
                    <tr>
                        <td class="pnm-ai-report-center"><?php echo (int) $ai_step['order']; ?></td>
                        <td><?php echo esc_html( $ai_step['objective'] ); ?></td>
                        <td><?php echo nl2br( esc_html( $ai_step['activity'] ) ); ?></td>
                        <td><?php echo nl2br( esc_html( $ai_step['success_criteria'] ) ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ( '' !== $ai['previous_session_context_prompt'] ) : ?>
        <details class="pnm-ai-report-context">
            <summary><?php echo __( 'Previous session context', 'plugnmeet' ); ?></summary>
            <p class="pnm-ai-report-text"><?php echo nl2br( esc_html( $ai['previous_session_context_prompt'] ) ); ?></p>
        </details>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_usage'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Usage breakdown', 'plugnmeet' ); ?></h3>
        <table class="wp-list-table widefat striped pnm-ai-report-table">
            <thead>
            <tr>
                <th><?php echo __( 'Role', 'plugnmeet' ); ?></th>
                <th class="pnm-ai-report-center"><?php echo __( 'Prompt tokens', 'plugnmeet' ); ?></th>
                <th class="pnm-ai-report-center"><?php echo __( 'Completion tokens', 'plugnmeet' ); ?></th>
                <th class="pnm-ai-report-center"><?php echo __( 'Total tokens', 'plugnmeet' ); ?></th>
                <?php if ( ! empty( $ai['has_usage_text_items'] ) ) : ?>
                    <th class="pnm-ai-report-center"><?php echo __( 'Text items', 'plugnmeet' ); ?></th>
                <?php endif; ?>
                <?php if ( ! empty( $ai['has_usage_audio'] ) ) : ?>
                    <th class="pnm-ai-report-center"><?php echo __( 'Billed audio', 'plugnmeet' ); ?></th>
                <?php endif; ?>
                <th class="pnm-ai-report-center"><?php echo __( 'Estimated cost', 'plugnmeet' ); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ( $ai['usage_rows'] as $ai_usage ) : ?>
                <tr>
                    <td><?php echo esc_html( $ai_usage['role_label'] ); ?></td>
                    <td class="pnm-ai-report-center"><?php echo number_format_i18n( $ai_usage['prompt_tokens'] ); ?></td>
                    <td class="pnm-ai-report-center"><?php echo number_format_i18n( $ai_usage['completion_tokens'] ); ?></td>
                    <td class="pnm-ai-report-center"><?php echo number_format_i18n( $ai_usage['total_tokens'] ); ?></td>
                    <?php if ( ! empty( $ai['has_usage_text_items'] ) ) : ?>
                        <td class="pnm-ai-report-center"><?php echo esc_html( $ai_usage['text_items_formatted'] ?: '—' ); ?></td>
                    <?php endif; ?>
                    <?php if ( ! empty( $ai['has_usage_audio'] ) ) : ?>
                        <td class="pnm-ai-report-center"><?php echo esc_html( $ai_usage['audio_formatted'] ?: '—' ); ?></td>
                    <?php endif; ?>
                    <td class="pnm-ai-report-center"><?php echo esc_html( $ai_usage['cost'] ); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <td><?php echo __( 'Total', 'plugnmeet' ); ?></td>
                <td class="pnm-ai-report-center"><?php echo number_format_i18n( $ai['total_prompt_tokens'] ); ?></td>
                <td class="pnm-ai-report-center"><?php echo number_format_i18n( $ai['total_completion_tokens'] ); ?></td>
                <td class="pnm-ai-report-center"><?php echo number_format_i18n( $ai['total_tokens'] ); ?></td>
                <?php if ( ! empty( $ai['has_usage_text_items'] ) ) : ?>
                    <td class="pnm-ai-report-center"><?php echo number_format_i18n( $ai['usage_total_text_items'] ); ?></td>
                <?php endif; ?>
                <?php if ( ! empty( $ai['has_usage_audio'] ) ) : ?>
                    <td class="pnm-ai-report-center"><?php echo esc_html( $ai['usage_total_audio_formatted'] ); ?></td>
                <?php endif; ?>
                <td class="pnm-ai-report-center"><?php echo esc_html( $ai['estimated_cost'] ); ?></td>
            </tr>
            </tfoot>
        </table>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_avatar_usage'] ) ) : ?>
        <h3 class="pnm-ai-report-heading"><?php echo __( 'Avatar usage', 'plugnmeet' ); ?></h3>
        <table class="wp-list-table widefat striped pnm-ai-report-table">
            <thead>
            <tr>
                <th><?php echo __( 'Avatar duration', 'plugnmeet' ); ?></th>
                <th class="pnm-ai-report-center"><?php echo __( 'Avatar estimated cost', 'plugnmeet' ); ?></th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td><?php echo esc_html( $ai['avatar_duration_formatted'] ); ?></td>
                <td class="pnm-ai-report-center"><?php echo ! empty( $ai['has_avatar_cost'] ) ? esc_html( $ai['avatar_estimated_cost'] ) : '—'; ?></td>
            </tr>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_grand_total'] ) ) : ?>
        <p class="pnm-ai-report-text">
            <strong><?php echo __( 'Grand total estimated cost', 'plugnmeet' ); ?>:</strong>
            <?php echo esc_html( $ai['grand_total_estimated_cost'] ); ?>
        </p>
    <?php endif; ?>

    <?php if ( ! empty( $ai['has_unpriced_usage'] ) ) : ?>
        <p class="pnm-ai-report-meta">
            <?php echo __( 'Usage marked as included ran on your own provider key and is billed by that provider, not by plugNmeet.', 'plugnmeet' ); ?>
        </p>
    <?php endif; ?>
</div>

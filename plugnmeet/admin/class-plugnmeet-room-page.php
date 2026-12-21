<?php
/**
 *
 * @since      1.0.0
 * @package    Plugnmeet
 * @subpackage Plugnmeet/admin
 * @author     Jibon Costa <jibon@mynaparrot.com>
 */

if ( ! defined( 'PLUGNMEET_BASE_NAME' ) ) {
    die;
}

if ( ! class_exists( 'PlugnmeetHelper' ) ) {
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'helpers/helper.php';
}

class Plugnmeet_RoomPage {

    public function roomsPage() {
        // check if user is allowed access
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_GET['task'] ) ) {
            if ( $_GET['task'] === "add" || $_GET['task'] === "edit" ) {
                $fields_values = $this->getFormData();
                require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/plugnmeet-admin-edit-room.php';
            }
        } else {
            require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-plugnmeet-rooms-list-table.php';

            $rooms_list_table = new Plugnmeet_Rooms_List_Table();
            $rooms_list_table->prepare_items();
            require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/plugnmeet-admin-display-rooms.php';
        }
    }

    public function settingsPage() {
        // check if user is allowed access
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        ?>

        <div class="wrap">
            <form action="options.php" method="post">
                <?php
                // output security fields
                settings_fields( 'plugnmeet_settings' );
                // output setting sections as collapsible cards
                $this->renderSettingsCards( 'plugnmeet-settings' );
                // submit button
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

	/**
	 * Renders registered settings sections as collapsible pnm-cards.
	 *
	 * Mirrors core do_settings_sections()/do_settings_fields() but wraps each
	 * section in a card. Sections start expanded unless listed in $collapsed_sections.
	 *
	 * @param string $page Settings page slug.
	 */
	public function renderSettingsCards( $page ) {
		if ( ! isset( $GLOBALS['wp_settings_sections'][ $page ] ) ) {
			return;
		}

		$subtitles = array(
			'plugnmeet_settings_config_section'        => __( 'Connection details for your plugNmeet server and client delivery.', 'plugnmeet' ),
			'plugnmeet_settings_options_section'       => __( 'Default technical configurations applied to every new session.', 'plugnmeet' ),
			'plugnmeet_settings_frontend_design_section' => __( 'Styling for the room page on your site.', 'plugnmeet' ),
			'plugnmeet_settings_client_design_section'  => __( 'Global defaults for the meeting client. Rooms can override the design and logo from their Design tab; copyright is always global.', 'plugnmeet' ),
			'plugnmeet_settings_ai_agent_section'       => __( 'Global limits and defaults for AI agents in web conferences and 1-on-1 autonomous sessions.', 'plugnmeet' ),
			'plugnmeet_settings_ai_avatar_section'      => __( 'Configure the realtime talking avatar for the AI agent. Avatar video minutes are billed separately from AI audio and token usage.', 'plugnmeet' ),
			'plugnmeet_settings_ai_byok_section'        => __( 'Optional custom API credentials and model overrides for AI agent sessions.', 'plugnmeet' ),
			'plugnmeet_settings_ai_mcp_section'         => __( 'Optional Model Context Protocol (MCP) tool servers available to AI agents and AI text chat.', 'plugnmeet' ),
		);

		// Advanced sections start collapsed to keep the page compact.
		$collapsed_sections = array(
			'plugnmeet_settings_ai_avatar_section',
			'plugnmeet_settings_ai_byok_section',
			'plugnmeet_settings_ai_mcp_section',
		);

		foreach ( (array) $GLOBALS['wp_settings_sections'][ $page ] as $section ) {
			if ( ! isset( $section['id'] ) ) {
				continue;
			}
			$section_id = $section['id'];
			$collapsed  = in_array( $section_id, $collapsed_sections, true );

			echo '<div class="pnm-card pnm-collapsible" data-collapsed="' . ( $collapsed ? 'true' : 'false' ) . '">';
			echo '<div class="pnm-card-header">';
			echo '<button type="button" class="pnm-card-toggle" aria-expanded="' . ( $collapsed ? 'false' : 'true' ) . '">';
			echo '<span class="pnm-card-title">' . esc_html( $section['title'] ) . '</span>';
			echo '<span class="pnm-card-subtitle">' . esc_html( isset( $subtitles[ $section_id ] ) ? $subtitles[ $section_id ] : '' ) . '</span>';
			echo '<span class="pnm-toggle-indicator" aria-hidden="true"></span>';
			echo '</button>';
			echo '</div>';
			echo '<div class="pnm-card-body">';

			if ( isset( $section['callback'] ) && is_callable( $section['callback'] ) ) {
				call_user_func( $section['callback'], $section );
			}

			if ( isset( $GLOBALS['wp_settings_fields'][ $page ][ $section_id ] ) ) {
				echo '<table class="form-table" role="presentation">';
				foreach ( (array) $GLOBALS['wp_settings_fields'][ $page ][ $section_id ] as $field ) {
					if ( ! isset( $field['id'], $field['callback'] ) ) {
						continue;
					}
					echo '<tr>';
					echo '<th scope="row">';
					if ( isset( $field['args']['label_for'] ) ) {
						echo '<label for="' . esc_attr( $field['args']['label_for'] ) . '">' . esc_html( $field['title'] ) . '</label>';
					} else {
						echo esc_html( $field['title'] );
					}
					echo '</th>';
					echo '<td>';
					if ( is_callable( $field['callback'] ) ) {
						call_user_func( $field['callback'], $field['args'] );
					}
					echo '</td>';
					echo '</tr>';
				}
				echo '</table>';
			}

			echo '</div>';
			echo '</div>';
		}
	}

    public function recordingsPage() {
        global $wpdb;

        $rooms = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, room_id, room_title FROM " . $wpdb->prefix . "plugnmeet_rooms WHERE published = %s ORDER BY `room_title` ASC", array( 1 ) ) );

        require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/plugnmeet-admin-display-recordings.php';
    }

    public function artifactsPage() {
        $artifact_id = isset( $_GET['artifact_id'] ) ? sanitize_text_field( $_GET['artifact_id'] ) : '';

        if ( ! empty( $artifact_id ) ) {
            $this->render_single_artifact( $artifact_id );
        } else {
            global $wpdb;

            $rooms = $wpdb->get_results( $wpdb->prepare(
                    "SELECT id, room_id, room_title FROM " . $wpdb->prefix . "plugnmeet_rooms WHERE published = %s ORDER BY `room_title` ASC",
                    array( 1 )
            ) );

            require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/plugnmeet-admin-display-artifacts.php';
        }
    }

    private function render_single_artifact( $artifact_id ) {
        if ( ! class_exists( "plugNmeetConnect" ) ) {
            require_once plugin_dir_path( dirname( __FILE__ ) ) . 'helpers/plugNmeetConnect.php';
        }

        $options = (object) get_option( "plugnmeet_settings" );
        $pnc     = new plugNmeetConnect( $options );
        $res     = $pnc->getArtifactInfo( $artifact_id );

        if ( ! $res->getStatus() ) {
            echo '<div class="notice notice-error"><p>' . esc_html( PlugnmeetHelper::get_response_message( $res ) ) . '</p></div>';

            return;
        }

        $info          = $res->getArtifactInfo();
        $metadata      = $info->getMetadata();
        $is_file_based = ( $metadata && $metadata->hasFileInfo() );

        $context = [
                'is_analytics'            => $info->getType() === \Mynaparrot\PlugnmeetProto\RoomArtifactType::MEETING_ANALYTICS,
                'is_meeting_summary'      => $info->getType() === \Mynaparrot\PlugnmeetProto\RoomArtifactType::MEETING_SUMMARY,
                'is_ai_session_summary'   => $info->getType() === \Mynaparrot\PlugnmeetProto\RoomArtifactType::AI_AGENT_SESSION_SUMMARY,
                'meeting_summary_content' => '',
                'ai_summary'              => [],
                'details'                 => [],
                'has_usage_breakdown'     => false,
                'usage_breakdown'         => [],
                'usage_breakdown_has_text_items' => false,
                'usage_breakdown_has_audio' => false,
                'has_usage_billing_note'  => false,
        ];

        $details = [
                __( 'Artifact ID', 'plugnmeet' ) => $info->getArtifactId(),
                __( 'Room ID', 'plugnmeet' )     => $info->getRoomId(),
                __( 'Type', 'plugnmeet' )        => $this->format_type_name( $info->getType() ),
                __( 'Created At', 'plugnmeet' )  => gmdate( 'Y-m-d H:i:s', strtotime( $info->getCreated() ) ),
        ];

        if ( $metadata ) {
            if ( $metadata->hasFileInfo() ) {
                $fileinfo                                  = $metadata->getFileInfo();
                $details[ __( 'File Size', 'plugnmeet' ) ] = round( $fileinfo->getFileSize() / 1024, 2 ) . ' KB';
                $details[ __( 'MIME Type', 'plugnmeet' ) ] = $fileinfo->getMimeType();
            }
            if ( $metadata->hasTokenUsage() ) {
                $usage                                          = $metadata->getTokenUsage();
                $details[ __( 'Token Usage', 'plugnmeet' ) ]    = $usage->getTotalTokens();
                $details[ __( 'Estimated Cost', 'plugnmeet' ) ] = $usage->hasTotalTokensEstimatedCost()
                        ? number_format( $usage->getTotalTokensEstimatedCost(), 4 )
                        : __( 'Included', 'plugnmeet' );

                $breakdown                                = $this->build_usage_breakdown( (array) $usage->getBreakdown() );
                $context['has_usage_breakdown']           = $breakdown['has_rows'];
                $context['usage_breakdown']               = $breakdown['rows'];
                $context['usage_breakdown_has_text_items'] = $breakdown['has_text_items'];
                $context['usage_breakdown_has_audio']     = $breakdown['has_audio'];
                $context['usage_breakdown_totals']        = $breakdown['totals'];
                $context['has_usage_billing_note']        = ! $usage->hasTotalTokensEstimatedCost();
            }
            if ( $metadata->hasDurationUsage() ) {
                $usage                                          = $metadata->getDurationUsage();
                $details[ __( 'Duration Usage', 'plugnmeet' ) ] = $usage->getDurationSec() . 's';
                $details[ __( 'Estimated Cost', 'plugnmeet' ) ] = $usage->hasDurationSecEstimatedCost()
                        ? number_format( $usage->getDurationSecEstimatedCost(), 4 )
                        : __( 'Included', 'plugnmeet' );
            }
            if ( $metadata->hasCharacterCountUsage() ) {
                $usage                                                 = $metadata->getCharacterCountUsage();
                $details[ __( 'Character Count Usage', 'plugnmeet' ) ] = $usage->getTotalCharacters();
                $details[ __( 'Estimated Cost', 'plugnmeet' ) ]        = $usage->hasTotalCharactersEstimatedCost()
                        ? number_format( $usage->getTotalCharactersEstimatedCost(), 4 )
                        : __( 'Included', 'plugnmeet' );
            }
        }

        foreach ( $details as $label => $value ) {
            $context['details'][] = [ 'label' => $label, 'value' => $value ];
        }

        if ( $context['is_analytics'] ) {
            if ( ! class_exists( "Plugnmeet_AnalyticsHelper" ) ) {
                require_once plugin_dir_path( dirname( __FILE__ ) ) . 'helpers/analyticsHelper.php';
            }
            try {
                $analyticshelper = new Plugnmeet_AnalyticsHelper( $artifact_id );
                $context         = array_merge( $context, $analyticshelper->get_context_data() );
            } catch ( \Exception $e ) {
                $context['is_analytics'] = false; // Prevent rendering analytics section on error.
                echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
            }
        } else if ( $context['is_meeting_summary'] ) {
            $this->populate_meeting_summary_context( $artifact_id, $context );
        } else if ( $context['is_ai_session_summary'] ) {
            try {
                if ( ! class_exists( "Plugnmeet_AiSummaryHelper" ) ) {
                    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'helpers/aiSummaryHelper.php';
                }
                $ai_helper             = new Plugnmeet_AiSummaryHelper( $artifact_id );
                $context['ai_summary'] = $ai_helper->get_summary_data();
            } catch ( Exception $e ) {
                echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
            }
        }

        $artifact_info = $info;

        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/plugnmeet-admin-display-artifact-details.php';
    }

    private function build_usage_breakdown( array $breakdown ): array {
        $labels = [
                'session'     => __( 'Session', 'plugnmeet' ),
                'delegation'  => __( 'Delegated model', 'plugnmeet' ),
                'summary'     => __( 'Summaries', 'plugnmeet' ),
                'speech_eval' => __( 'Pronunciation assessment', 'plugnmeet' ),
                'vision'      => __( 'Image reading (vision)', 'plugnmeet' ),
        ];

        $rows       = [];
        $prompt     = 0;
        $completion = 0;
        $audio_ms   = 0;
        $text_items = 0;

        foreach ( $labels as $role => $label ) {
            $row_prompt     = (int) ( $breakdown[ $role . '_prompt_tokens' ] ?? 0 );
            $row_completion = (int) ( $breakdown[ $role . '_completion_tokens' ] ?? 0 );
            $row_audio      = 0;
            $row_text_items = 0;

            if ( 'session' === $role ) {
                $row_audio      = (int) ( $breakdown['audio_millis'] ?? 0 );
                $row_text_items = (int) ( $breakdown['text_items'] ?? 0 );
            } elseif ( 'speech_eval' === $role ) {
                $row_audio = (int) ( $breakdown['speech_eval_audio_millis'] ?? 0 );
            }

            if ( $row_prompt < 1 && $row_completion < 1 && $row_audio < 1 && $row_text_items < 1 ) {
                continue;
            }

            $rows[] = [
                    'role_label'        => $label,
                    'prompt_tokens'     => $row_prompt,
                    'completion_tokens' => $row_completion,
                    'total_tokens'      => $row_prompt + $row_completion,
                    'has_text_items'    => $row_text_items > 0,
                    'text_items'        => $row_text_items,
                    'has_audio'         => $row_audio > 0,
                    'audio_formatted'   => $row_audio > 0 ? $this->format_usage_audio( $row_audio ) : '',
            ];

            $prompt     += $row_prompt;
            $completion += $row_completion;
            $audio_ms   += $row_audio;
            $text_items += $row_text_items;
        }

        return [
                'rows'            => $rows,
                'has_rows'        => ! empty( $rows ),
                'has_text_items'  => $text_items > 0,
                'has_audio'       => $audio_ms > 0,
                'totals'          => [
                        'prompt_tokens'     => $prompt,
                        'completion_tokens' => $completion,
                        'total_tokens'      => $prompt + $completion,
                        'text_items'        => $text_items,
                        'audio_formatted'   => $audio_ms > 0 ? $this->format_usage_audio( $audio_ms ) : '',
                ],
        ];
    }

    private function format_usage_audio( int $millis ): string {
        $seconds = max( 1, intdiv( $millis, 1000 ) );
        $minutes = intdiv( $seconds, 60 );
        $rest    = $seconds % 60;

        return $minutes > 0 ? sprintf( '%dm %ds', $minutes, $rest ) : sprintf( '%ds', $rest );
    }

    private function populate_meeting_summary_context( $artifact_id, &$context ) {
        if ( ! class_exists( "plugNmeetConnect" ) ) {
            require_once plugin_dir_path( dirname( __FILE__ ) ) . 'helpers/plugNmeetConnect.php';
        }

        $options = (object) get_option( "plugnmeet_settings" );
        $pnc     = new plugNmeetConnect( $options );
        $res     = $pnc->getArtifactDownloadToken( $artifact_id );

        if ( $res->getStatus() ) {
            $server_url = rtrim( trim( (string) $options->plugnmeet_server_url ), '/' );
            $host       = $server_url . "/download/artifact/" . $res->getToken();
            $response   = wp_remote_get( $host, array( 'timeout' => 60 ) );

            if ( is_wp_error( $response ) ) {
                echo '<div class="notice notice-error"><p>' . esc_html( $response->get_error_message() ) . '</p></div>';
            } else {
                $summarycontent = wp_remote_retrieve_body( $response );
                // Remove the header "Meeting Summary for: [UUID]\n---\n" using regex.
                $cleancontent                       = preg_replace(
                        '~^Meeting Summary for:.*\R+\R+---\R+\R+~s',
                        '',
                        $summarycontent
                );
                $cleancontent                       = str_replace( "h3>", "h6>", $cleancontent );
                $context['meeting_summary_content'] = $cleancontent;
            }
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html( PlugnmeetHelper::get_response_message( $res ) ) . '</p></div>';
        }
    }

    private function format_type_name( $type ) {
        if ( \Mynaparrot\PlugnmeetProto\RoomArtifactType::AI_AGENT_SESSION_SUMMARY === $type ) {
            return __( 'AI Session Summary', 'plugnmeet' );
        }
        if ( \Mynaparrot\PlugnmeetProto\RoomArtifactType::AI_AGENT_USAGE === $type ) {
            return __( 'AI Agent Usage', 'plugnmeet' );
        }
        if ( \Mynaparrot\PlugnmeetProto\RoomArtifactType::AI_AGENT_AVATAR_USAGE === $type ) {
            return __( 'AI Agent Avatar Usage', 'plugnmeet' );
        }
        if ( \Mynaparrot\PlugnmeetProto\RoomArtifactType::AI_AGENT_TRANSCRIPT === $type ) {
            return __( 'AI Session Transcript', 'plugnmeet' );
        }

        $name = \Mynaparrot\PlugnmeetProto\RoomArtifactType::name( $type );

        return ucwords( strtolower( str_replace( '_', ' ', $name ) ) );
    }

    private function getFormData() {
        $data = new stdClass();
        if ( isset( $_GET['id'] ) ) {
            $result = $this->getRoomById( sanitize_text_field( $_GET['id'] ) );
            if ( $result ) {
                $data = $result;
            }
        }
        $fields_values = array(
                'id'               => isset( $data->id ) ? $data->id : 0,
                'room_id'          => isset( $data->room_id ) ? $data->room_id : "",
                'room_title'       => isset( $data->room_title ) ? $data->room_title : "",
                'description'      => isset( $data->description ) ? $data->description : "",
                'moderator_pass'   => isset( $data->moderator_pass ) ? $data->moderator_pass : "",
                'attendee_pass'    => isset( $data->attendee_pass ) ? $data->attendee_pass : "",
                'welcome_message'  => isset( $data->welcome_message ) ? $data->welcome_message : "",
                'max_participants' => isset( $data->max_participants ) ? $data->max_participants : 0,
                'roles'            => isset( $data->roles ) && $data->roles !== "" ? json_decode( $data->roles, true ) : array(),
                'published'        => isset( $data->published ) ? $data->published : 1,
        );

        if ( ! class_exists( "PlugnmeetHelper" ) ) {
            require plugin_dir_path( dirname( __FILE__ ) ) . 'helpers/helper.php';
        }

        if ( empty( $fields_values['moderator_pass'] ) ) {
            $fields_values['moderator_pass'] = PlugnmeetHelper::secureRandomKey( 10 );
        }
        if ( empty( $fields_values['attendee_pass'] ) ) {
            $fields_values['attendee_pass'] = PlugnmeetHelper::secureRandomKey( 10 );
        }

        $room_metadata = isset( $data->room_metadata ) ? (array) json_decode( $data->room_metadata, true ) : [];
        foreach ( PlugnmeetHelper::$roomMetadataItems as $item ) {
            $fields_values[ $item ] = isset( $room_metadata[ $item ] ) ? $room_metadata[ $item ] : [];
        }
        $fields_values['room_mode'] = PlugnmeetHelper::getRoomMode( $room_metadata );

        return $fields_values;
    }

    public function getRoomById( $id, $published_only = false ) {
        global $wpdb;
        if ( ! $id ) {
            return null;
        }

        $sql  = "SELECT * FROM " . $wpdb->prefix . "plugnmeet_rooms WHERE id = %d";
        $args = array( $id );
        if ( $published_only ) {
            $sql    .= " AND published = %s";
            $args[] = '1';
        }

        return $wpdb->get_row( $wpdb->prepare( $sql, $args ) );
    }
}

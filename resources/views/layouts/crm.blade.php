<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sells CRM')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --background: #f8f7f8;
            --ink: #292932;
            --muted: #96969f;
            --line: #efedf0;
            --pink: #cf2e56;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--background);
            color: var(--ink);
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .crm-sidebar {
            width: 238px;
            height: 100vh;
            background: #fff;
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--line);
        }

        .crm-brand {
            min-height: 72px;
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 0 22px;
            color: #292932;
            border-bottom: 1px solid #f2f0f2;
        }

        .crm-brand-icon {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #202126;
            color: #fff;
            font-size: 15px;
        }

        .crm-brand-name {
            font-size: 15px;
            font-weight: 750;
            letter-spacing: -.03em;
            line-height: 1.2;
        }

        .crm-brand-caption {
            color: #a2a2aa;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: .13em;
            margin-top: 4px;
        }

        .crm-sidebar-close {
            display: none;
            margin-left: auto;
            color: #777;
            border: 0;
            background: transparent;
            font-size: 20px;
        }

        .crm-nav {
            flex: 1;
            overflow-y: auto;
            padding: 19px 13px 24px;
            scrollbar-width: thin;
        }

        .crm-nav-group+.crm-nav-group {
            margin-top: 21px;
        }

        .crm-nav-heading {
            padding: 0 11px;
            margin-bottom: 8px;
            color: #a0a0a8;
            font-size: 14px;
            font-weight: 750;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        .crm-nav a {
            color: #73747c;
            display: flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
            padding: 9px 11px;
            border: 1px solid transparent;
            border-radius: 8px;
            margin-bottom: 3px;
            font-size: 14px;
            font-weight: 550;
        }

        .crm-nav a i {
            width: 17px;
            color: #9a9aa2;
            font-size: 15px;
            text-align: center;
        }

        .crm-nav a:hover {
            color: #292932;
            background: #faf8f9;
        }

        .crm-nav a.active {
            color: #bd244c;
            background: #fff0f3;
            border-color: #ffe4ea;
            font-weight: 700;
        }

        .crm-nav a.active i {
            color: #cf2e56;
        }

        .crm-main {
            margin-left: 238px;
            min-height: 100vh;
        }

        .crm-topbar {
            min-height: 69px;
            background: #fff;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 10px 34px;
        }

        .crm-header-title {
            font-size: 15px;
            font-weight: 730;
            letter-spacing: -.02em;
        }

        .crm-header-kicker {
            color: #a0a0a8;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .crm-header-account {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .crm-account-avatar {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #fde9ee;
            color: #c72b51;
            font-size: 14px;
            font-weight: 750;
        }

        .crm-account-name {
            color: #292932;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.25;
        }

        .crm-account-role {
            color: #9999a1;
            font-size: 14px;
            text-transform: capitalize;
            margin-top: 3px;
        }

        .crm-logout {
            border-radius: 9px;
            padding: 7px 10px;
            font-weight: 600;
            border-color: #ece9ed;
            color: #777;
        }

        .crm-sidebar-toggle {
            display: none;
            width: 36px;
            height: 36px;
            border: 1px solid #e5eaf2;
            border-radius: 10px;
            background: #fff;
            color: #344054;
            font-size: 18px;
        }

        .crm-sidebar-backdrop {
            display: none;
        }

        .crm-content {
            /* max-width: 1580px; */
            /* margin: 0 auto; */
            padding: 30px 34px;
        }

        .crm-card,
        .stat-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(35, 25, 35, .03);
        }

        .stat-card {
            padding: 20px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 750;
        }

        .dashboard-page {
            /* max-width: 1420px; */
            margin: 0 auto;
        }

        .dashboard-intro {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 23px;
        }

        .eyebrow {
            color: #c72b51;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .14em;
            margin-bottom: 7px;
        }

        .dashboard-intro h2 {
            margin: 0;
            color: #282830;
            font-size: 24px;
            font-weight: 750;
            letter-spacing: -.05em;
        }

        .dashboard-intro p {
            margin: 5px 0 0;
            color: #92929b;
            font-size: 14px;
        }

        .wave {
            color: #d43a61;
            font-size: 18px;
        }

        .button-primary,
        .button-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 9px;
            padding: 10px 14px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
        }

        .button-primary {
            color: #fff;
            background: #cf2e56;
            box-shadow: 0 5px 12px rgba(207, 46, 86, .18);
        }

        .button-primary:hover {
            color: #fff;
            background: #b92048;
        }

        .button-secondary {
            color: #494951;
            border: 1px solid #e9e6e9;
            background: #fff;
        }

        .button-secondary:hover {
            color: #c72b51;
            border-color: #f3ccd5;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 13px;
            margin-bottom: 15px;
        }

        .metrics-grid-team {
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        }

        .metric-card,
        .panel {
            min-width: 0;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(35, 25, 35, .025);
        }

        .metric-card {
            padding: 16px 17px;
            min-height: 145px;
        }

        .metric-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .metric-icon {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            font-size: 15px;
        }

        .metric-icon.violet {
            background: #f0edff;
            color: #765cdc;
        }

        .metric-icon.mint {
            background: #e5f7f0;
            color: #23a47a;
        }

        .metric-icon.amber {
            background: #fff3dd;
            color: #db9a24;
        }

        .metric-icon.rose {
            background: #ffedf1;
            color: #d43b5e;
        }

        .metric-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 8px;
            border-radius: 20px;
            background: #f8f7f8;
            color: #94949c;
            font-size: 14px;
            font-weight: 650;
        }

        .metric-chip.positive {
            color: #20936d;
            background: #eaf8f2;
        }

        .metric-label {
            color: #888992;
            font-size: 14px;
            font-weight: 600;
        }

        .metric-value {
            margin-top: 3px;
            color: #26262e;
            font-size: 25px;
            line-height: 1.15;
            font-weight: 760;
            letter-spacing: -.04em;
        }

        .metric-note {
            color: #a0a0a8;
            font-size: 14px;
            margin-top: 5px;
        }

        .dashboard-panels {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(275px, .85fr);
            gap: 14px;
            align-items: stretch;
        }

        .panel {
            padding: 18px;
        }

        .panel-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 15px;
        }

        .panel-heading h3 {
            color: #2b2b33;
            font-size: 14px;
            font-weight: 730;
            margin: 0;
        }

        .panel-heading p {
            color: #a0a0a8;
            font-size: 14px;
            margin: 4px 0 0;
        }

        .text-link {
            color: #c32a50;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
        }

        .text-link i {
            margin-left: 3px;
        }

        .panel-menu {
            color: #a5a5ad;
            width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            border: 1px solid #efedf0;
            border-radius: 8px;
        }

        .activity-table-wrap {
            width: 100%;
            overflow: auto;
        }

        .activity-table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
        }

        .activity-table th {
            color: #a1a1aa;
            font-size: 14px;
            letter-spacing: .07em;
            text-transform: uppercase;
            font-weight: 750;
            padding: 9px 8px;
            border-bottom: 1px solid #f0eef1;
        }

        .activity-table td {
            color: #73747c;
            font-size: 14px;
            padding: 10px 8px;
            border-bottom: 1px solid #f4f2f4;
        }

        .activity-table tr:last-child td {
            border-bottom: 0;
        }

        .business-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .business-avatar,
        .member-avatar {
            display: grid;
            flex: none;
            place-items: center;
            width: 28px;
            height: 28px;
            border-radius: 9px;
            background: #fff0f3;
            color: #c82c52;
            font-size: 14px;
            font-weight: 750;
        }

        .business-cell strong,
        .member-info strong {
            display: block;
            color: #34343c;
            font-size: 14px;
            font-weight: 700;
        }

        .business-cell small,
        .member-info small {
            display: block;
            color: #a3a3ab;
            font-size: 14px;
            margin-top: 3px;
        }

        .status-badge {
            display: inline-block;
            max-width: 130px;
            overflow: hidden;
            text-overflow: ellipsis;
            border-radius: 20px;
            padding: 4px 7px;
            color: var(--status-color);
            background: #f8f3f5;
            font-size: 14px;
            font-weight: 700;
        }

        .status-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 96px;
            padding: 3px 3px 12px;
            border-bottom: 1px solid #f2f0f2;
        }

        .status-summary strong {
            display: block;
            color: #2d2d35;
            font-size: 26px;
            letter-spacing: -.04em;
        }

        .status-summary span:not(.donut-chart span) {
            color: #9c9ca4;
            font-size: 14px;
        }

        .donut-chart {
            width: 72px;
            height: 72px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: conic-gradient(#cf3158 var(--chart-value), #f5edf0 0);
            position: relative;
        }

        .donut-chart::before {
            content: "";
            width: 53px;
            height: 53px;
            background: #fff;
            border-radius: 50%;
            position: absolute;
        }

        .donut-chart span {
            position: relative;
            color: #34343b;
            font-size: 14px;
            font-weight: 750;
        }

        .donut-chart small {
            color: #85858d;
            font-size: 14px;
        }

        .status-list {
            padding-top: 7px;
        }

        .status-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 35px 35px;
            gap: 7px;
            align-items: center;
            padding: 7px 0;
        }

        .status-name {
            display: flex;
            align-items: center;
            gap: 8px;
            overflow: hidden;
            color: #686971;
            font-size: 14px;
        }

        .status-name i {
            flex: none;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--status-color);
        }

        .status-total,
        .status-percent {
            text-align: right;
            color: #47474f;
            font-size: 14px;
            font-weight: 700;
        }

        .status-percent {
            color: #a3a3aa;
            font-weight: 550;
        }

        .panel-footer-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 11px -18px -18px;
            padding: 12px 18px;
            border-top: 1px solid #f1eff1;
            color: #bd2850;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .panel-footer-link:hover {
            background: #fffbfc;
            color: #9e1b40;
        }

        .empty-state {
            min-height: 215px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            text-align: center;
        }

        .empty-state>span {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            background: #fff0f3;
            border-radius: 12px;
            color: #d13a5e;
            font-size: 18px;
            margin-bottom: 11px;
        }

        .empty-state strong {
            color: #37373f;
            font-size: 14px;
        }

        .empty-state p {
            max-width: 280px;
            color: #9999a2;
            font-size: 14px;
            line-height: 1.65;
            margin: 5px 0 12px;
        }

        .empty-chart {
            min-height: 175px;
            display: flex;
            align-items: center;
            flex-direction: column;
            justify-content: center;
        }

        .empty-chart p {
            color: #a0a0a8;
            font-size: 14px;
            margin: 12px 0 0;
        }

        .chart-placeholder {
            height: 68px;
            width: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            gap: 9px;
            padding: 0 7px 10px;
            border-bottom: 1px solid #eceaee;
            background: repeating-linear-gradient(to bottom, transparent 0, transparent 22px, #f4f2f4 23px, #f4f2f4 24px);
        }

        .chart-placeholder span {
            width: 9%;
            border-radius: 5px 5px 0 0;
            background: linear-gradient(180deg, #eaa0b2, #f9e8ed);
        }

        .chart-placeholder span:nth-child(1) {
            height: 34%
        }

        .chart-placeholder span:nth-child(2) {
            height: 55%
        }

        .chart-placeholder span:nth-child(3) {
            height: 44%
        }

        .chart-placeholder span:nth-child(4) {
            height: 75%
        }

        .chart-placeholder span:nth-child(5) {
            height: 58%
        }

        .chart-placeholder span:nth-child(6) {
            height: 88%
        }

        .chart-placeholder span:nth-child(7) {
            height: 68%
        }

        .dashboard-footnote {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 16px;
            color: #a3a3ab;
            font-size: 14px;
        }

        .dashboard-footnote i {
            color: #29a17b;
            margin-right: 5px;
        }

        .member-list {
            display: flex;
            flex-direction: column;
        }

        .member-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 2px;
            border-bottom: 1px solid #f2f0f2;
        }

        .member-row:last-child {
            border-bottom: 0;
        }

        .member-avatar {
            width: 31px;
            height: 31px;
            border-radius: 50%;
            background: #f0edff;
            color: #745bd3;
        }

        .member-info {
            flex: 1;
        }

        .online-indicator {
            color: #27936e;
            background: #eaf8f2;
            border-radius: 20px;
            padding: 5px 8px;
            font-size: 14px;
            font-weight: 700;
        }

        .access-list>div {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 0;
            border-bottom: 1px solid #f2f0f2;
        }

        .access-icon {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            border-radius: 9px;
            background: #f7f4ff;
            color: #755bd8;
        }

        .access-list>div>span:nth-child(2) {
            flex: 1;
        }

        .access-list strong,
        .access-list small {
            display: block;
        }

        .access-list strong {
            color: #404048;
            font-size: 14px;
        }

        .access-list small {
            color: #a0a0a8;
            font-size: 14px;
            margin-top: 3px;
        }

        .access-check {
            color: #35a77f;
            font-size: 14px;
        }

        .team-recent-panel {
            margin-top: 14px;
        }

        .welcome-panel {
            min-height: 315px;
            display: grid;
            grid-template-columns: .9fr 1.1fr;
            align-items: center;
            overflow: hidden;
            border: 1px solid #f0e9ed;
            border-radius: 17px;
            background: linear-gradient(115deg, #fff 0%, #fff 51%, #fff7f8 51%, #fff9fa 100%);
            box-shadow: 0 8px 28px rgba(67, 28, 43, .035);
        }

        .welcome-art {
            min-height: 315px;
            position: relative;
            display: grid;
            place-items: center;
            overflow: hidden;
            background: radial-gradient(ellipse at 53% 47%, #ffe4eb 0, #fff4f6 42%, #fff 75%);
        }

        .art-orbit {
            position: absolute;
            border: 1px solid rgba(207, 46, 86, .12);
            border-radius: 50%;
        }

        .orbit-one {
            width: 210px;
            height: 210px;
        }

        .orbit-two {
            width: 285px;
            height: 285px;
        }

        .art-spark {
            position: absolute;
            color: #cf3158;
        }

        .spark-one {
            top: 25%;
            left: 23%;
            font-size: 23px;
        }

        .spark-two {
            right: 21%;
            bottom: 26%;
            font-size: 19px;
            color: #e99aab;
        }

        .art-card {
            width: 185px;
            height: 138px;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: flex-start;
            flex-direction: column;
            justify-content: space-between;
            padding: 18px;
            transform: rotate(-5deg);
            background: rgba(255, 255, 255, .92);
            border: 1px solid #fff;
            border-radius: 15px;
            box-shadow: 0 17px 45px rgba(141, 48, 75, .14);
            color: #cf3158;
        }

        .art-card>i:first-child {
            font-size: 21px;
        }

        .art-card span {
            color: #32323a;
            font-size: 16px;
            font-weight: 750;
            line-height: 1.25;
            letter-spacing: -.04em;
        }

        .art-card>i:last-child {
            position: absolute;
            top: 17px;
            right: 17px;
            color: #aaa;
        }

        .welcome-copy {
            padding: 32px 8% 32px 7%;
        }

        .welcome-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #c52e52;
            background: #ffedf1;
            border-radius: 20px;
            padding: 7px 10px;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .08em;
        }

        .welcome-copy h3 {
            max-width: 370px;
            margin: 16px 0 8px;
            color: #2b2b33;
            font-size: 24px;
            line-height: 1.2;
            letter-spacing: -.045em;
        }

        .welcome-copy>p {
            max-width: 390px;
            color: #85858e;
            font-size: 14px;
            line-height: 1.8;
        }

        .welcome-next {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 12px;
            border: 1px solid #f0edef;
            border-radius: 11px;
            background: rgba(255, 255, 255, .8);
        }

        .welcome-next>i {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            border-radius: 9px;
            background: #fff0df;
            color: #df9a2e;
        }

        .welcome-next strong,
        .welcome-next small {
            display: block;
        }

        .welcome-next strong {
            color: #484850;
            font-size: 14px;
        }

        .welcome-next small {
            color: #9999a1;
            font-size: 14px;
            margin-top: 3px;
        }

        .permission-group {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 14px;
        }

        @media (max-width: 991px) {
            .crm-sidebar {
                width: min(280px, 86vw);
                transform: translateX(-105%);
                transition: transform .22s ease;
            }

            .crm-sidebar.is-open {
                transform: translateX(0);
            }

            .crm-sidebar-close,
            .crm-sidebar-toggle {
                display: inline-grid;
                place-items: center;
            }

            .crm-sidebar-backdrop.is-visible {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 999;
                background: rgba(15, 23, 42, .48);
                backdrop-filter: blur(2px);
            }

            .crm-main {
                margin-left: 0;
            }

            .crm-topbar {
                padding: 12px 20px;
            }

            .crm-content {
                padding: 24px 20px;
            }
        }

        @media (max-width: 575px) {
            .crm-topbar {
                gap: 12px;
                padding: 12px 16px;
            }

            .crm-header-title {
                font-size: 17px;
            }

            .crm-header-account {
                gap: 8px;
            }

            .crm-account-avatar {
                width: 34px;
                height: 34px;
            }

            .crm-account-role {
                display: none;
            }

            .crm-logout {
                padding: 7px 9px;
                font-size: 0;
            }

            .crm-logout i {
                font-size: 15px;
            }

            .crm-content {
                padding: 20px 16px;
            }
        }

        @media (max-width: 1150px) {
            .crm-content {
                padding-left: 24px;
                padding-right: 24px;
            }

            .metrics-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dashboard-panels {
                grid-template-columns: minmax(0, 1.35fr) minmax(255px, .9fr);
            }
        }

        @media (max-width: 767px) {
            .dashboard-panels {
                grid-template-columns: 1fr;
            }

            .welcome-panel {
                grid-template-columns: 1fr;
            }

            .welcome-art {
                min-height: 215px;
            }

            .welcome-copy {
                padding: 26px;
            }
        }

        @media (max-width: 575px) {
            .crm-content {
                padding: 18px 14px 23px;
            }

            .dashboard-intro {
                align-items: flex-start;
                flex-direction: column;
                margin-bottom: 18px;
            }

            .dashboard-intro h2 {
                font-size: 21px;
            }

            .metrics-grid,
            .metrics-grid-team {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 9px;
            }

            .metric-card {
                min-height: 137px;
                padding: 13px 12px;
            }

            .metric-value {
                font-size: 22px;
            }

            .metric-chip {
                font-size: 14px;
                padding: 4px 6px;
            }

            .panel {
                padding: 14px;
            }

            .panel-footer-link {
                margin: 10px -14px -14px;
                padding: 11px 14px;
            }

            .dashboard-footnote {
                font-size: 14px;
            }

            .welcome-art {
                min-height: 190px;
            }

            .welcome-copy {
                padding: 21px 19px 24px;
            }

            .welcome-copy h3 {
                font-size: 21px;
            }

            .crm-header-kicker {
                display: none;
            }
        }
    </style>
</head>

<body>
    @php
        $crmUser = auth()->user();
        $canViewDashboard = $crmUser->hasPermission('dashboard');
        $canViewData = $crmUser->hasPermission('data');
        $canViewFollowUps = $crmUser->hasPermission('followups');
        $canViewCalls = $crmUser->hasPermission('calls');
        $canViewDistribution = $crmUser->hasPermission('distribution');
        $canViewImports = $crmUser->hasPermission('imports');
        $canViewTeams = $crmUser->isSuperAdmin() && $crmUser->hasPermission('teams');
        $canViewEmployees = $crmUser->isSuperAdmin() && $crmUser->hasPermission('employees');
        $designationAccessName = strtolower((string) ($crmUser->designationRecord?->name ?? $crmUser->designation));
        $isAdminOrHead = $crmUser->isSuperAdmin()
            || in_array($crmUser->role, ['admin', 'head'], true)
            || str_contains($designationAccessName, 'admin')
            || str_contains($designationAccessName, 'head');
        $canViewMyTeam = ($crmUser->isSuperAdmin() && \App\Models\User::unassignedEmployees()->exists()) || (
            $crmUser->isTeamLeader()
            && (! $crmUser->designationRecord?->permissions_configured || $crmUser->hasPermission('teams'))
            && $crmUser->ledTeamsWithActiveMembers()->exists()
        );
        $canViewReports = $isAdminOrHead || $crmUser->isTeamLeader() || $crmUser->hasPermission('reports');
        $canViewLiveActivity = $crmUser->isSuperAdmin() || $crmUser->isTeamLeader();
        $canViewNotifications = $crmUser->hasPermission('notifications');
        $canViewSettings = $crmUser->hasPermission('settings');
        $canViewAuditLogs = $crmUser->hasPermission('audit_logs');
        $canCaptureCallDetails = $isAdminOrHead;
    @endphp
    <aside class="crm-sidebar" id="crm-sidebar" aria-label="Main navigation">
        <div class="crm-brand">
            <div class="crm-brand-icon"><i class="bi bi-graph-up-arrow"></i></div>
            <div>
                <div class="crm-brand-name">Sells CRM</div>
                <div class="crm-brand-caption">SALES WORKSPACE</div>
            </div>
            <button type="button" class="crm-sidebar-close" aria-label="Close navigation" aria-controls="crm-sidebar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <nav class="crm-nav">
            @if($canViewDashboard || $canViewMyTeam || ! $crmUser->isSuperAdmin())
                <div class="crm-nav-group">
                    <div class="crm-nav-heading">Workspace</div>
                    @if($canViewDashboard)
                        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i
                                class="bi bi-grid"></i> Dashboard</a>
                    @endif
                    @if($canViewMyTeam)
                        <a href="{{ route('my-team.index') }}" class="{{ request()->routeIs('my-team.*') ? 'active' : '' }}"><i
                                class="bi bi-people"></i> My Team</a>
                    @endif
                </div>
            @endif
            @if($canViewData || $canViewFollowUps || $canViewCalls || $canViewImports || $isAdminOrHead)
                <div class="crm-nav-group">
                    <div class="crm-nav-heading">Sales</div>
                    @if($isAdminOrHead)
                        <a href="{{ route('admin.leads.index') }}" class="{{ request()->routeIs('admin.leads.*') ? 'active' : '' }}"><i class="bi bi-person-lines-fill"></i> Leads</a>
                    @endif
                    @if($canViewData)
                        <a href="{{ route('data.index') }}" class="{{ request()->routeIs('data.index') ? 'active' : '' }}"><i
                                class="bi bi-people"></i> Data</a>
                    @endif
                    @if($canViewFollowUps)
                        <a href="#"><i class="bi bi-calendar-check"></i> Follow-ups</a>
                    @endif
                    @if($canViewCalls)
                        <a href="{{ route('calls.index') }}" class="{{ request()->routeIs('calls.*') ? 'active' : '' }}"><i class="bi bi-telephone"></i> Calls</a>
                    @endif
                    @if(! $crmUser->isSuperAdmin() && ($canViewData || $canViewCalls || $crmUser->isTeamLeader()))
                        <a href="{{ route('my-leads.index') }}" class="{{ request()->routeIs('my-leads.*') ? 'active' : '' }}"><i class="bi bi-person-check"></i> My Leads</a>
                    @endif
                    @if($canViewDistribution && $canViewData)
                        <a href="{{ route('data.distribution.allocations') }}" class="{{ request()->routeIs('data.distribution.*') ? 'active' : '' }}"><i class="bi bi-share"></i> Data Distribution</a>
                    @endif
                    @if($canViewImports)
                        <a href="{{ route('data.imports.index') }}"
                            class="{{ request()->routeIs('data.imports.*') ? 'active' : '' }}"><i class="bi bi-upload"></i> Data
                            Imports</a>
                    @endif
                </div>
            @endif
            @if($canViewTeams || $canViewEmployees)
                <div class="crm-nav-group">
                    <div class="crm-nav-heading">Organization</div>
                    @if($canViewTeams)
                        <a href="{{ route('admin.teams.index') }}"
                            class="{{ request()->routeIs('admin.teams.*') ? 'active' : '' }}"><i class="bi bi-diagram-3"></i>
                            Teams</a>
                    @endif
                    @if($canViewEmployees)
                        <a href="{{ route('admin.employees.index') }}"
                            class="{{ request()->routeIs('admin.employees.*') ? 'active' : '' }}"><i
                                class="bi bi-person-badge"></i> Employees</a>
                        <a href="{{ route('admin.designations.index') }}"
                            class="{{ request()->routeIs('admin.designations.*') ? 'active' : '' }}"><i
                                class="bi bi-diagram-2"></i> Designation Hierarchy</a>
                        <a href="{{ route('admin.locations.index') }}"
                            class="{{ request()->routeIs('admin.locations.*') ? 'active' : '' }}"><i class="bi bi-geo-alt"></i>
                            Data Locations</a>
                        <a href="{{ route('admin.industries.index') }}"
                            class="{{ request()->routeIs('admin.industries.*') ? 'active' : '' }}"><i
                                class="bi bi-buildings"></i> Industry Types</a>
                    @endif
                </div>
            @endif
            @if($canViewReports || $canViewLiveActivity || ! $crmUser->isSuperAdmin())
                <div class="crm-nav-group">
                    <div class="crm-nav-heading">Insights</div>
                    @if($canViewReports)
                        <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}"><i class="bi bi-bar-chart"></i> Reports</a>
                    @endif
                    @if(! $crmUser->isSuperAdmin())
                        <a href="{{ route('my-activity') }}" class="{{ request()->routeIs('my-activity') ? 'active' : '' }}"><i class="bi bi-stopwatch"></i> My Activity</a>
                    @endif
                    @if($canViewLiveActivity)
                        <a href="{{ route('live-activity.index') }}" class="{{ request()->routeIs('live-activity.*') ? 'active' : '' }}"><i class="bi bi-broadcast"></i> Live Activity</a>
                    @endif
                </div>
            @endif
            @if($canViewNotifications || $canViewSettings || $canViewAuditLogs)
                <div class="crm-nav-group">
                    <div class="crm-nav-heading">Administration</div>
                    @if($canViewNotifications)
                        <a href="#"><i class="bi bi-bell"></i> Notifications</a>
                    @endif
                    @if($canViewSettings)
                        <a href="#"><i class="bi bi-gear"></i> Settings</a>
                    @endif
                    @if($canViewAuditLogs)
                        <a href="#"><i class="bi bi-journal-text"></i> Audit Logs</a>
                    @endif
                </div>
            @endif
        </nav>
    </aside>
    <div class="crm-sidebar-backdrop" aria-hidden="true"></div>
    <main class="crm-main">
        <header class="crm-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="crm-sidebar-toggle" aria-label="Open navigation"
                    aria-controls="crm-sidebar" aria-expanded="false">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <div class="crm-header-kicker">Sells CRM / Workspace</div>
                    <h1 class="crm-header-title mb-0">@yield('title', 'Dashboard')</h1>
                </div>
            </div>
            <div class="crm-header-account">
                <div class="crm-account-avatar" aria-hidden="true">{{ strtoupper(substr($crmUser->name, 0, 1)) }}</div>
                <div class="d-none d-sm-block">
                    <div class="crm-account-name">{{ $crmUser->name }}</div>
                    <div class="crm-account-role">{{ str_replace('_', ' ', $crmUser->role) }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="ms-1">
                    @csrf
                    <button class="btn btn-sm btn-outline-secondary crm-logout" aria-label="Log out"><i
                            class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline"> Logout</span></button>
                </form>
            </div>
        </header>
        <div class="crm-content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
    @if($crmUser && ($crmUser->hasPermission('calls') || $crmUser->hasPermission('data')))
        @include('partials.call-quotation-modal')
    @endif
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const crmSidebar = document.getElementById('crm-sidebar');
        const crmSidebarToggle = document.querySelector('.crm-sidebar-toggle');
        const crmSidebarClose = document.querySelector('.crm-sidebar-close');
        const crmSidebarBackdrop = document.querySelector('.crm-sidebar-backdrop');

        function setCrmSidebarOpen(isOpen) {
            crmSidebar.classList.toggle('is-open', isOpen);
            crmSidebarBackdrop.classList.toggle('is-visible', isOpen);
            crmSidebarToggle.setAttribute('aria-expanded', String(isOpen));
        }

        crmSidebarToggle.addEventListener('click', function () {
            setCrmSidebarOpen(!crmSidebar.classList.contains('is-open'));
        });
        crmSidebarClose.addEventListener('click', function () {
            setCrmSidebarOpen(false);
        });
        crmSidebarBackdrop.addEventListener('click', function () {
            setCrmSidebarOpen(false);
        });
        crmSidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setCrmSidebarOpen(false);
            });
        });
    </script>
    <script src="{{ asset('js/data-distribution.js') }}?v={{ filemtime(public_path('js/data-distribution.js')) }}"></script>
    @if($crmUser && ($crmUser->hasPermission('calls') || $crmUser->hasPermission('data')))
        <script>
            (() => {
                const modalElement = document.getElementById('call-quotation-modal');
                const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
                const canCaptureCallDetails = @json($canCaptureCallDetails);
                const form = document.getElementById('call-quotation-form');
                const error = document.getElementById('call-quotation-error');
                let detailsUrl = null;
                let activeRow = null;

                document.querySelectorAll('.js-call-link').forEach(link => link.addEventListener('click', async () => {
                    const token = document.querySelector('meta[name="csrf-token"]').content;
                    try {
                        const response = await fetch(link.dataset.callLogUrl, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                            body: JSON.stringify({ phone_number: link.dataset.phoneNumber })
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(result.message || 'Could not log this call.');
                        if (!canCaptureCallDetails) return;
                        detailsUrl = result.details_url;
                        activeRow = link.closest('tr');
                        const rowForm = activeRow?.querySelector('.js-call-details-form');
                        if (rowForm) {
                            rowForm.action = detailsUrl;
                            rowForm.querySelectorAll('textarea, button[type="submit"]').forEach(control => control.disabled = false);
                            activeRow.querySelector('[name="client_amount"]')?.removeAttribute('disabled');
                            activeRow.querySelector('[data-call-detail-hint]')?.remove();
                        }
                        document.getElementById('call-quotation-business').textContent = `${link.dataset.businessName || 'Client'} · ${link.dataset.phoneNumber}`;
                        form.reset(); error.classList.add('d-none');
                        modal.show();
                    } catch (exception) {
                        console.error(exception);
                    }
                }));

                form.addEventListener('submit', async event => {
                    event.preventDefault();
                    const button = form.querySelector('[type="submit"]');
                    button.disabled = true; error.classList.add('d-none');
                    try {
                        const response = await fetch(detailsUrl, {
                            method: 'PATCH', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                            body: JSON.stringify({ project_quotation: form.project_quotation.value, client_amount: form.client_amount.value || null })
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Could not save call details.');
                        if (activeRow) {
                            const quotation = activeRow.querySelector('[name="project_quotation"]');
                            const amount = activeRow.querySelector('[name="client_amount"]');
                            if (quotation) quotation.value = result.project_quotation || '';
                            if (amount) amount.value = result.client_amount || '';
                        }
                        modal.hide();
                    } catch (exception) {
                        error.textContent = exception.message; error.classList.remove('d-none');
                    } finally { button.disabled = false; }
                });

                document.querySelectorAll('.js-call-details-form').forEach(callForm => callForm.addEventListener('submit', async event => {
                    event.preventDefault();
                    if (!callForm.action) return;
                    const button = callForm.querySelector('[type="submit"]');
                    const message = callForm.querySelector('[data-call-detail-message]');
                    button.disabled = true; message.textContent = 'Saving…'; message.className = 'small mt-1 text-secondary';
                    try {
                        const response = await fetch(callForm.action, {
                            method: 'PATCH', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                            body: JSON.stringify({ project_quotation: callForm.project_quotation.value, client_amount: callForm.elements.client_amount.value || null })
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Could not save call details.');
                        message.textContent = result.message; message.className = 'small mt-1 text-success';
                    } catch (exception) {
                        message.textContent = exception.message; message.className = 'small mt-1 text-danger';
                    } finally { button.disabled = false; }
                }));
            })();
        </script>
    @endif
    @if($crmUser && ! $crmUser->isSuperAdmin())
        <script>
            (() => {
                const endpoint = @json(route('employee-activity.heartbeat'));
                const token = @json(csrf_token());
                let lastInput = Date.now();
                let lastSent = 0;
                let ended = false;
                let hiddenTransition = 0;
                const markActive = () => { lastInput = Date.now(); };
                ['pointerdown', 'keydown', 'click', 'touchstart'].forEach(event => document.addEventListener(event, markActive, { passive: true }));
                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'hidden') hiddenTransition = 1;
                    send(true);
                });
                async function send(activity = false) {
                    if (ended || Date.now() - lastSent < 5000) return;
                    lastSent = Date.now();
                    try {
                        const response = await fetch(endpoint, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                            body: JSON.stringify({ is_visible: document.visibilityState === 'visible', engagement_state: Date.now() - lastInput > 300000 ? 'idle' : 'active', activity, tab_switch_increment: hiddenTransition })
                        });
                        if (response.ok && (await response.json()).ended) ended = true;
                        hiddenTransition = 0;
                    } catch (_) { /* next heartbeat retries */ }
                }
                send(true);
                window.setInterval(() => send(Date.now() - lastInput < 25000), 20000);
            })();
        </script>
    @endif
</body>

</html>

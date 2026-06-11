#!/usr/bin/env python3
"""Generate grouped OpenAPI 3.0 docs from CodeIgniter route definitions (excludes v4/v5)."""

from __future__ import annotations

import json
import os
import re
import textwrap
from collections import defaultdict
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CONFIG_DIR = ROOT / "src/application/config"
CONTROLLERS_DIR = ROOT / "src/application/controllers"
DOCS_DIR = ROOT / "docs"

ROUTE_FILES = [
    CONFIG_DIR / "routes.php",
    CONFIG_DIR / "routes/api/v3.php",
    CONFIG_DIR / "routes/api/v3/admin.php",
    CONFIG_DIR / "routes/api/v3/notification.php",
    CONFIG_DIR / "routes/api/v3/location.php",
    CONFIG_DIR / "routes/api/v3/location_alert.php",
    CONFIG_DIR / "routes/api/v3/notice.php",
    CONFIG_DIR / "routes/api/WeChat.php",
]

HTTP_SUFFIXES = ("get", "post", "put", "delete", "patch", "options", "head")

ROUTE_RE = re.compile(
    r"\$route\[(?P<key>'[^']+'|\"[^\"]+\")\]"
    r"(?P<method>(?:\['(?:GET|POST|PUT|DELETE|PATCH|OPTIONS|HEAD)'\])+)?"
    r"\s*=\s*'(?P<controller>[^']+)'\s*;(?:\s*//(?P<comment>.*))?"
)

METHOD_SUFFIX_RE = re.compile(
    r"function\s+(?P<name>\w+)_(?P<http>get|post|put|delete|patch|options|head)\s*\(",
    re.IGNORECASE,
)

# Functional groups aligned with routes.php section comments
ROUTE_GROUP_RULES: list[tuple[str, str]] = [
    (r"^api/health_check", "system"),
    (r"^api/git", "system"),
    (r"^api/check_version", "system"),
    (r"^api/routes$", "system"),
    (r"^api/create_locker_sticker", "utility"),
    (r"^api/(create_report|delete_report|report_status|report_export|private_class_complete_report)", "report"),
    (r"^api/v3/(verify_username|change_password|login|logout|init_setting|additional_setting|get_app_init_message|get_allow_purecast)", "auth-init"),
    (r"^api/v3/(view_|get_filter_list|get_location_notice|get_location_id|get_language|schedule_tab|app_logo)", "catalog"),
    (r"^api/v3/(booking|cancel_booking|temp_booking|get_booking_history|view_booking_history|get_visit_history|get_cancel_history)", "booking"),
    (r"^api/v3/(update_notification|get_notification_history|notification/)", "notification"),
    (r"^api/v3/(add_favourite|remove_favourite|get_favourite_)", "favourites"),
    (r"^api/v3/(update_profile|update_client_setting|get_client_info|update_client_info|client/|get_client_qrcode|bind_wechat|get_enews|view_my_purchase|change_password|get_login_info|generate_pdf)", "profile"),
    (r"^api/v3/client_", "client-lifecycle"),
    (r"^api/v3/admin", "admin"),
    (r"^api/v3/(admin_|get_checkin_schedule|update_class_details|get_bookings_by_class|admin_check_in|admin_sign_in|get_client_alert|check_module_permission|waitlist_confirm|class_admin|search_client|get_client_profile|get_client_schedule|get_client_visit|get_client_cancellation|get_contact_logs|update_contact_logs|batch_contact_logs|get_all_logs|add_waitlist_to_class|apply_suspension|add_contact_logs|client_form|create_zoom|get_zoom|sync_zoom|create_meeting|send_to_|share_recording|update_meeting|zoom_|admin_reset_password|reset_password|delete_account|sync_mbo|get_class_by_date|change_booking_service|get_client_penalty|upload_workshop|admin_update_client|get_client_notification|create_temp_profile|search_temp_profile)", "admin"),
    (r"^api/v3/(check_in_report|group_x_report)", "report"),
    (r"^api/v3/(cache_info|clean)", "cache"),
    (r"^api/v3/(buy_client_service|update_client_service)", "mbo"),
    (r"^api/v3/referral", "referral"),
    (r"^api/v3/(get_punch_in|sign_up_punch|punchInChallenge)", "campaign"),
    (r"^api/v3/contact_us", "contact"),
    (r"^api/v3/(get_vaccination|update_vaccination)", "vaccination"),
    (r"^api/v3/(location/|location_alert/|notice/|get_location_opening_hour)", "location"),
    (r"^api/v3/(trigger_send|check_cron|send_notification|send_apps_notification)", "notification-push"),
    (r"^api/v3/(get_banners|get_home_banners|get_advertisement|view_badge|get_badge|mark_badge)", "content"),
    (r"^api/v3/(get_locker|add_locker|delete_locker)", "locker"),
    (r"^api/v3/get_(referral|punch_in|privacy|terms|points|popup|fuze|buddy)", "app-text"),
    (r"^api/v3/get_privileges", "privileges"),
    (r"^api/v3/(send_notification|send_class_|class_change_|merge_profile)", "v2-admin"),
    (r"^api/v3/(checkIfMember|getReferralInfo)", "mini-app"),
    (r"^api/v3/(get_voucher|hide_voucher|signUp|update_app_badge|app_referral|get_member_points|get_points_history|get_reward_list|add_point|redeem_reward|br_daily|campaign_redeem)", "mscrm"),
    (r"^api/v3/(get_penalty_alert|get_alert|get_events|get_event_|get_copywriting)", "events-alerts"),
    (r"^api/v3/(video/|otp/|inbody/|crontab|email/|wechatreferral|notifier/|submit_pos)", "integrations"),
    (r"^api/v3/get_reset_credit", "reset-credit"),
    (r"^api/v3/admin/get_reset_credit", "reset-credit"),
    (r"^api/v3/(update_absent|auto_cancel|get_workshop|get_class|upload_s3|get_client_profile_from_mbo|trigger_send_email|update_unpaid|get_mbo|test_|testing_|checkJpush|henry_|send_email_job|count_penalty|db_read|replace_xmas|check_evoucher|testing_handle|prerequisite|cny2020|clientSuspension|test$|testindex)", "testing"),
    (r"^api/WeChat/", "wechat"),
]

API_TYPE_MAP = {
    "string": "string",
    "number": "number",
    "integer": "integer",
    "int": "integer",
    "boolean": "boolean",
    "bool": "boolean",
    "object": "object",
    "array": "array",
    "file": "string",
}


class ControllerParser:
    """Extract request fields from controller PHP source."""

    def __init__(self, controllers_dir: Path):
        self.controllers_dir = controllers_dir
        self._file_index: dict[str, Path] = {}
        self._content_cache: dict[Path, str] = {}
        self._build_index()

    def _build_index(self) -> None:
        for php in self.controllers_dir.rglob("*.php"):
            rel = str(php.relative_to(self.controllers_dir).with_suffix("")).replace(os.sep, "/")
            self._file_index[rel.lower()] = php

    def _content(self, path: Path) -> str:
        if path not in self._content_cache:
            self._content_cache[path] = path.read_text(encoding="utf-8", errors="ignore")
        return self._content_cache[path]

    @staticmethod
    def split_controller(controller: str) -> tuple[str, str]:
        parts = controller.split("/")
        if len(parts) == 1:
            return parts[0], "index"
        return "/".join(parts[:-1]), parts[-1]

    def resolve_file(self, controller: str) -> Path | None:
        class_path, _ = self.split_controller(controller)
        return self._file_index.get(class_path.lower())

    def extract_method(self, controller: str, http: str) -> tuple[str, str] | None:
        _, action = self.split_controller(controller)
        php = self.resolve_file(controller)
        if not php:
            return None
        content = self._content(php)
        pattern = re.compile(
            rf"/\*\*(?P<doc>.*?)\*/\s*public\s+function\s+{re.escape(action)}_{re.escape(http)}\s*\(",
            re.DOTALL | re.IGNORECASE,
        )
        match = pattern.search(content)
        if not match:
            pattern2 = re.compile(
                rf"public\s+function\s+{re.escape(action)}_{re.escape(http)}\s*\(",
                re.IGNORECASE,
            )
            match2 = pattern2.search(content)
            if not match2:
                return None
            doc = ""
            start = match2.end()
        else:
            doc = match.group("doc")
            start = match.end()
        brace = content.find("{", start)
        if brace < 0:
            return doc, ""
        depth = 0
        for i in range(brace, len(content)):
            if content[i] == "{":
                depth += 1
            elif content[i] == "}":
                depth -= 1
                if depth == 0:
                    return doc, content[brace + 1 : i]
        return doc, ""

    @staticmethod
    def _map_api_type(api_type: str) -> str:
        return API_TYPE_MAP.get(api_type.lower(), "string")

    @staticmethod
    def _default_field_type(field: str) -> str:
        string_ids = {
            "notification_id",
            "wechat_open_id",
            "uuid",
            "wechat_code",
            "wechat_formid",
            "mbo_client_uid",
            "mbo_client_rssid",
            "otp",
            "channel",
            "template",
            "recipient",
            "user_type",
            "cancelled_from",
            "booked_from",
            "platform",
            "region_code",
            "action",
        }
        if field in string_ids:
            return "string"
        if field.endswith("_id") or field.endswith("_ids"):
            return "integer"
        if field in {
            "book_type",
            "late_cancel",
            "staff_id",
            "client_id",
            "region_id",
            "language_id",
            "class_id",
            "booking_id",
            "eachpage",
            "page",
            "ttl",
        }:
            return "integer"
        if field.startswith("is_") or field.startswith("has_") or field in {
            "bring_friend",
            "include_sub_profile",
            "jwt",
            "delete_account",
        }:
            return "boolean"
        return "string"

    @classmethod
    def _infer_type_from_usage(cls, field: str, body: str) -> str:
        if re.search(rf"\(int\)\s*\$this->requestParam->{field}\b", body):
            return "integer"
        if re.search(rf"\(bool\)\s*\$this->requestParam->{field}\b", body):
            return "boolean"
        if re.search(rf"trim\(\s*\$this->requestParam->{field}\b", body):
            return "string"
        coalesce = re.search(rf"\$this->requestParam->{field}\s*\?\?\s*([^;,\n]+)", body)
        if coalesce:
            default = coalesce.group(1).strip()
            if default in ("false", "true"):
                return "boolean"
            if default in ("0", "1") or default.isdigit():
                return "integer"
            if default in ("''", '""', "null"):
                return "string"
        if re.search(rf"\$this->requestParam->{field}\s*\?\?\s*array\(", body):
            return "array"
        if re.search(rf"\$this->requestParam->{field}\s*\?\?\s*\[", body):
            return "array"
        return cls._default_field_type(field)

    def parse_fields(self, controller: str, http: str, route_path: str = "") -> dict:
        extracted = self.extract_method(controller, http)
        if not extracted:
            return {"body": {}, "query": [], "required": []}
        doc, body = extracted
        fields: dict[str, dict] = {}
        required: set[str] = set()

        for m in re.finditer(r"@apiParam\s+\{(\w+)\}\s+(\w+)\s*(.*)", doc, re.I):
            api_type, name, desc = m.group(1), m.group(2), m.group(3).strip()
            fields[name] = {
                "type": self._map_api_type(api_type),
                **({"description": desc} if desc else {}),
            }
            if desc and "optional" not in desc.lower():
                required.add(name)

        for m in re.finditer(r"\$this->requestParam->(\w+)", body):
            name = m.group(1)
            if name not in fields:
                fields[name] = {"type": self._infer_type_from_usage(name, body)}

        for m in re.finditer(r"!isset\(\$this->requestParam->(\w+)\)", body):
            required.add(m.group(1))
        for m in re.finditer(r"isset\(\$this->requestParam->(\w+)\)\s*===\s*false", body):
            required.add(m.group(1))

        for m in re.finditer(
            r"property_exists\(\$this->requestParam,\s*['\"](\w+)['\"]\)\s*==\s*false", body
        ):
            required.add(m.group(1))

        for m in re.finditer(r"\$required\s*=\s*array\(([^)]+)\)", body):
            for item in re.findall(r"['\"](\w+)['\"]", m.group(1)):
                required.add(item)
                fields.setdefault(item, {"type": "string"})

        query: list[dict] = []
        seen_query: set[str] = set()
        if http == "get":
            for m in re.finditer(r"\$this->(?:input->get|get)\(['\"](\w+)['\"]\)", body):
                name = m.group(1)
                if name in seen_query:
                    continue
                seen_query.add(name)
                schema: dict = {"type": "integer"} if name.endswith("_id") else {"type": "string"}
                query.append({"name": name, "in": "query", "schema": schema})

        class_path, _ = self.split_controller(controller)
        if http == "post" and (
            class_path.lower().startswith("admin")
            or "/admin/" in route_path
            or "admin" in route_path.split("/")
        ):
            fields.setdefault("staff_id", {"type": "integer", "description": "Admin staff ID (required by MY_Controller)"})
            required.add("staff_id")

        return {"body": fields, "query": query, "required": sorted(required)}

    def body_schema(self, controller: str, http: str, route_path: str = "") -> dict | None:
        if http not in ("post", "put", "patch"):
            return None
        parsed = self.parse_fields(controller, http, route_path)
        if not parsed["body"]:
            return None
        schema: dict = {
            "type": "object",
            "properties": parsed["body"],
        }
        req = [f for f in parsed["required"] if f in parsed["body"]]
        if req:
            schema["required"] = req
        return schema


def load_controller_methods() -> dict[str, dict[str, set[str]]]:
    mapping: dict[str, dict[str, set[str]]] = defaultdict(lambda: defaultdict(set))
    for php_file in CONTROLLERS_DIR.rglob("*.php"):
        rel = php_file.relative_to(CONTROLLERS_DIR)
        key = str(rel.with_suffix("")).replace(os.sep, "/").lower()
        content = php_file.read_text(encoding="utf-8", errors="ignore")
        for match in METHOD_SUFFIX_RE.finditer(content):
            mapping[key][match.group("name").lower()].add(match.group("http").lower())
        for match in re.finditer(r"public\s+function\s+(\w+)\s*\(", content):
            name = match.group(1).lower()
            if name in ("__construct", "get_instance"):
                continue
            if not any(name.endswith(f"_{s}") for s in HTTP_SUFFIXES):
                mapping[key][name].add("post")
    return mapping


def parse_route_key(raw: str) -> tuple[str, list[str]]:
    methods: list[str] = []
    for m in re.finditer(r"\['(GET|POST|PUT|DELETE|PATCH|OPTIONS|HEAD)'\]", raw):
        methods.append(m.group(1).lower())
    route = re.sub(r"\['(?:GET|POST|PUT|DELETE|PATCH|OPTIONS|HEAD)'\]", "", raw).strip("'\"")
    return route, methods


def openapi_path(route: str) -> str:
    path = "/" + route.lstrip("/")
    return re.sub(r"\(:any\)", "{param}", re.sub(r"\(:num\)", "{id}", path))


def infer_group(route: str) -> str:
    route = route.lstrip("/")
    for pattern, group in ROUTE_GROUP_RULES:
        if re.search(pattern, route):
            return group
    if route.startswith("api/v3/"):
        segment = route[len("api/v3/") :].split("/")[0]
        if "/" in route[len("api/v3/") :]:
            return segment.replace("_", "-")
        return "misc"
    if route.startswith("api/"):
        return route[len("api/") :].split("/")[0]
    return "misc"


def is_api_route(route: str) -> bool:
    route = route.lstrip("/")
    if not route.startswith("api/"):
        return False
    if re.search(r"(?:^|/)v[45](?:/|$)", route):
        return False
    return True


def resolve_http_methods(
    route_methods: list[str],
    controller: str,
    controller_map: dict[str, dict[str, set[str]]],
) -> list[str]:
    if route_methods:
        return sorted(set(route_methods))
    parts = controller.split("/")
    for key_variant in ("/".join(parts[:-1]).lower(), parts[0].lower()):
        actions = controller_map.get(key_variant, {})
        act = parts[-1].lower()
        if act in actions and actions[act]:
            return sorted(actions[act])
    actions = controller_map.get(parts[0].lower(), {})
    act = parts[1].lower() if len(parts) > 1 else "index"
    if act in actions and actions[act]:
        return sorted(actions[act])
    return ["post"]


def parse_routes(controller_map: dict[str, dict[str, set[str]]]) -> list[dict]:
    routes: list[dict] = []
    seen: set[tuple[str, str]] = set()
    for route_file in ROUTE_FILES:
        if not route_file.exists():
            continue
        for line in route_file.read_text(encoding="utf-8", errors="ignore").splitlines():
            line = line.strip()
            if not line.startswith("$route["):
                continue
            m = ROUTE_RE.search(line)
            if not m:
                continue
            route_raw, route_methods = parse_route_key(m.group("key"))
            if not is_api_route(route_raw):
                continue
            controller = m.group("controller")
            comment = (m.group("comment") or "").strip()
            for http in resolve_http_methods(route_methods, controller, controller_map):
                path = openapi_path(route_raw)
                key = (path, http)
                if key in seen:
                    continue
                seen.add(key)
                routes.append(
                    {
                        "path": path,
                        "method": http,
                        "controller": controller,
                        "group": infer_group(route_raw),
                        "summary": comment or f"{http.upper()} {path}",
                        "description": f"Controller: `{controller}`",
                    }
                )
    routes.sort(key=lambda r: (r["group"], r["path"], r["method"]))
    return routes


def path_parameters(path: str) -> list[dict]:
    params: list[dict] = []
    for name in re.findall(r"\{(\w+)\}", path):
        schema: dict = {"type": "integer"} if name == "id" else {"type": "string"}
        params.append({"name": name, "in": "path", "required": True, "schema": schema})
    return params


def operation_object(route: dict, parser: ControllerParser) -> dict:
    tag = route["group"].replace("-", " ").title()
    op: dict = {
        "tags": [tag],
        "summary": route["summary"],
        "description": route["description"],
        "operationId": re.sub(r"[^a-zA-Z0-9_]", "_", f"{route['method']}_{route['path']}".strip("_")),
        "responses": {
            "200": {
                "description": "Success",
                "content": {
                    "application/json": {
                        "schema": {"$ref": "#/components/schemas/ResponseEnvelope"}
                    }
                },
            }
        },
    }
    if route["method"] in ("post", "put", "patch"):
        body_schema = parser.body_schema(route["controller"], route["method"], route["path"])
        if body_schema:
            op["requestBody"] = {
                "required": bool(body_schema.get("required")),
                "content": {"application/json": {"schema": body_schema}},
            }
        else:
            op["requestBody"] = {
                "required": False,
                "content": {
                    "application/json": {"schema": {"type": "object", "additionalProperties": True}}
                },
            }
    parameters = path_parameters(route["path"])
    parsed = parser.parse_fields(route["controller"], route["method"], route["path"])
    if route["method"] == "get":
        parameters.extend(parsed["query"])
        for name, schema in (("region_id", "integer"), ("language_id", "integer")):
            if not any(p["name"] == name for p in parameters):
                parameters.append({"name": name, "in": "query", "schema": {"type": schema}})
    if parameters:
        op["parameters"] = parameters
    return op


def build_paths_dict(routes: list[dict], parser: ControllerParser) -> dict:
    paths: dict = {}
    for route in routes:
        paths.setdefault(route["path"], {})[route["method"]] = operation_object(route, parser)
    return paths


def yaml_key(key: str) -> str:
    key = str(key)
    if re.fullmatch(r"\d+", key):
        return json.dumps(key)
    if re.match(r"^[A-Za-z0-9_.-]+$", key):
        return key
    return json.dumps(key, ensure_ascii=False)


def to_yaml(obj, indent=0) -> str:
    sp = "  " * indent
    if obj is None:
        return "null"
    if isinstance(obj, bool):
        return "true" if obj else "false"
    if isinstance(obj, (int, float)):
        return str(obj)
    if isinstance(obj, str):
        if re.search(r"[:#\[\]{}&*!|>'\"%@`]", obj) or obj.startswith(" ") or "\n" in obj:
            return json.dumps(obj, ensure_ascii=False)
        return obj
    if isinstance(obj, list):
        if not obj:
            return "[]"
        lines = []
        for item in obj:
            if isinstance(item, (dict, list)):
                rendered = to_yaml(item, indent + 1)
                if "\n" in rendered:
                    lines.append(f"{sp}-\n{rendered}")
                else:
                    lines.append(f"{sp}- {rendered}")
            else:
                lines.append(f"{sp}- {to_yaml(item, indent + 1)}")
        return "\n".join(lines)
    if isinstance(obj, dict):
        if not obj:
            return "{}"
        lines = []
        for k, v in obj.items():
            key = yaml_key(k)
            if isinstance(v, list):
                if not v:
                    lines.append(f"{sp}{key}: []")
                elif all(not isinstance(i, (dict, list)) for i in v):
                    lines.append(f"{sp}{key}:")
                    for item in v:
                        lines.append(f"{sp}  - {to_yaml(item, indent + 1)}")
                else:
                    lines.append(f"{sp}{key}:")
                    lines.append(to_yaml(v, indent + 1))
            elif isinstance(v, dict):
                lines.append(f"{sp}{key}:")
                lines.append(to_yaml(v, indent + 1))
            else:
                lines.append(f"{sp}{key}: {to_yaml(v, indent + 1)}")
        return "\n".join(lines)
    return json.dumps(obj, ensure_ascii=False)


SECURITY_SCHEMES = {
    "XToken": {"type": "apiKey", "in": "header", "name": "X-Token", "description": "Application token"},
    "XDate": {"type": "apiKey", "in": "header", "name": "X-Date", "description": "Request timestamp"},
    "XAuthorization": {
        "type": "apiKey",
        "in": "header",
        "name": "X-Authorization",
        "description": "User session (username:hash)",
    },
    "XJwtToken": {"type": "apiKey", "in": "header", "name": "X-Jwt-Token", "description": "JWT user token"},
}

SCHEMAS = {
    "ResponseEnvelope": {
        "type": "object",
        "properties": {
            "error": {"type": "integer", "example": 0, "description": "0 = success"},
            "data": {"type": "object", "additionalProperties": True},
            "meta": {"type": "object", "additionalProperties": True},
        },
    }
}


def main() -> None:
    controller_map = load_controller_methods()
    parser = ControllerParser(CONTROLLERS_DIR)
    routes = parse_routes(controller_map)
    grouped: dict[str, list[dict]] = defaultdict(list)
    body_count = 0
    for route in routes:
        grouped[route["group"]].append(route)
        if route["method"] in ("post", "put", "patch") and parser.body_schema(
            route["controller"], route["method"], route["path"]
        ):
            body_count += 1

    DOCS_DIR.mkdir(parents=True, exist_ok=True)
    paths_dir = DOCS_DIR / "paths"
    if paths_dir.exists():
        for old in paths_dir.glob("*.yaml"):
            old.unlink()
    paths_dir.mkdir(parents=True, exist_ok=True)
    components_dir = DOCS_DIR / "components"
    components_dir.mkdir(parents=True, exist_ok=True)

    all_paths: dict = {}
    tags: list[dict] = []

    for group in sorted(grouped):
        group_paths = build_paths_dict(grouped[group], parser)
        tag_name = group.replace("-", " ").title()
        tags.append({"name": tag_name, "description": f"Routes in `{group}`"})
        group_spec = {
            "openapi": "3.0.0",
            "info": {"title": f"PURE 360 API - {tag_name}", "version": "3.0.0"},
            "tags": [{"name": tag_name}],
            "paths": group_paths,
            "components": {"schemas": SCHEMAS},
        }
        (paths_dir / f"{group}.yaml").write_text(to_yaml(group_spec) + "\n", encoding="utf-8")
        all_paths.update(group_paths)

    (components_dir / "security.yaml").write_text(
        to_yaml({"securitySchemes": SECURITY_SCHEMES}) + "\n", encoding="utf-8"
    )
    (components_dir / "schemas.yaml").write_text(to_yaml(SCHEMAS) + "\n", encoding="utf-8")

    root = {
        "openapi": "3.0.0",
        "info": {
            "title": "PURE 360 App API",
            "version": "3.0.0",
            "description": textwrap.dedent(
                """
                PURE 360 App API OpenAPI 3.0 specification.

                Generated from CodeIgniter route definitions in:
                - src/application/config/routes.php
                - src/application/config/routes/api/v3/*

                Excluded: all api/v4/* and api/v5/* routes.

                Routes are grouped by domain under docs/paths/.
                HTTP methods are inferred from controller action_method naming.
                POST/PUT/PATCH body fields are extracted from controller source code.
                """
            ).strip(),
        },
        "servers": [{"url": "/", "description": "API root"}],
        "tags": tags,
        "security": [{"XToken": [], "XDate": []}],
        "paths": all_paths,
        "components": {"securitySchemes": SECURITY_SCHEMES, "schemas": SCHEMAS},
    }
    (DOCS_DIR / "openapi.yaml").write_text(to_yaml(root) + "\n", encoding="utf-8")
    (DOCS_DIR / "openapi.json").write_text(
        json.dumps(root, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )

    group_list = "\n".join(
        f"| `{g}` | `paths/{g}.yaml` | {len(grouped[g])} |"
        for g in sorted(grouped)
    )
    readme = f"""# PURE 360 App API — OpenAPI

Auto-generated OpenAPI 3.0 documentation from route definitions and controller source code.

POST/PUT/PATCH request body fields are parsed from `$this->requestParam`, `@apiParam`, and `$required` arrays in controllers.

## Structure

```
docs/
├── openapi.json          # Recommended for import (Postman/Insomnia)
├── openapi.yaml          # Complete spec (all routes)
├── paths/                # Grouped by domain
│   ├── auth-init.yaml
│   ├── booking.yaml
│   ├── admin.yaml
│   └── ...
└── components/
    ├── security.yaml
    └── schemas.yaml
```

## Scope

| Included | Excluded |
|----------|----------|
| `api/v3/*`, `api/*` (non-versioned) | `api/v4/*` |
| Health check, git, report utilities | `api/v5/*` |

## Route Groups

| Group | File | Operations |
|-------|------|------------|
{group_list}

## Regenerate

```bash
python3 scripts/generate_openapi.py
```

**Total**: {len(routes)} operations across {len(grouped)} groups.
"""
    (DOCS_DIR / "README.md").write_text(readme, encoding="utf-8")
    post_total = sum(1 for r in routes if r["method"] in ("post", "put", "patch"))
    print(
        f"Generated {len(routes)} operations in {len(grouped)} groups "
        f"({body_count}/{post_total} POST bodies with fields) -> {DOCS_DIR}"
    )


if __name__ == "__main__":
    main()

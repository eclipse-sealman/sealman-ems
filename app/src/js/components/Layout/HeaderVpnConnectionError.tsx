// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

import { WarningOutlined } from "@mui/icons-material";
import { Box } from "@mui/material";
import { Tooltip } from "@mui/material";
import { useTranslation } from "react-i18next";

interface HeaderVpnConnectionErrorProps {
    error: string;
}

const HeaderVpnConnectionError = ({ error }: HeaderVpnConnectionErrorProps) => {
    const { t } = useTranslation();

    return (
        <Box {...{ sx: { display: "flex", flexDirection: "row", alignItems: "center", gap: 1 } }}>
            <Box {...{ sx: { color: "text.secondary", fontSize: "0.95rem", lineHeight: 1 } }}>
                {t("header.connection.error")}
            </Box>
            <Tooltip title={error}>
                <WarningOutlined {...{ color: "error" }} />
            </Tooltip>
        </Box>
    );
};

export default HeaderVpnConnectionError;

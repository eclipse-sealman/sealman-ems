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

import { getColumns, TextColumn } from "@arteneo/forge";
import React from "react";
import DateTimeSecondsColumn from "~app/components/Table/columns/DateTimeSecondsColumn";
import ImportFileRowLogColumnNameColumn from "~app/components/Table/columns/ImportFileRowLogColumnNameColumn";
import LogLevelColumn from "~app/components/Table/columns/LogLevelColumn";

const columns = {
    columnName: <ImportFileRowLogColumnNameColumn />,
    logLevel: <LogLevelColumn />,
    message: <TextColumn />,
    createdAt: <DateTimeSecondsColumn />,
};

export default getColumns(columns);

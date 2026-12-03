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

import { LockOutlined } from "@mui/icons-material";
import React from "react";
import Builder from "~app/components/Crud/Builder";
import getColumns from "~app/entities/AccessTag/columns";
import getFields from "~app/entities/AccessTag/fields";
import getFilters from "~app/entities/AccessTag/filters";

const AccessTag = () => {
    const columns = getColumns();
    const filters = getFilters();
    const fields = getFields();

    return (
        <Builder
            {...{
                endpointPrefix: "/accesstag",
                title: "route.title.accessTag",
                icon: <LockOutlined />,
                listProps: {
                    columns,
                    filters,
                },
                createProps: {
                    fields,
                },
                editProps: {
                    fields,
                },
            }}
        />
    );
};

export default AccessTag;

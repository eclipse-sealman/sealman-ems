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
import BuilderActionsColumn from "~app/components/Table/columns/BuilderActionsColumn";
import CreatedAtByColumn from "~app/components/Table/columns/CreatedAtByColumn";
import EnumColorColumn from "~app/components/Table/columns/EnumColorColumn";
import UpdatedAtByColumn from "~app/components/Table/columns/UpdatedAtByColumn";
import ImportFileDetails from "~app/entities/ImportFile/actions/ImportFileDetails";
import ImportFileProcess from "~app/entities/ImportFile/actions/ImportFileProcess";
import { status } from "~app/entities/ImportFile/enums";

const columns = {
    filename: <TextColumn />,
    status: <EnumColorColumn {...{ enum: status }} />,
    updatedAt: <UpdatedAtByColumn />,
    createdAt: <CreatedAtByColumn />,
    actions: (
        <BuilderActionsColumn
            {...{
                render: ({ deleteAction }) => (
                    <>
                        <ImportFileDetails />
                        <ImportFileProcess />
                        {deleteAction}
                    </>
                ),
            }}
        />
    ),
};

export default getColumns(columns);

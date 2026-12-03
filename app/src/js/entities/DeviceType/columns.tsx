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

import { BooleanColumn, EnumColumn, getColumns, TextColumn } from "@arteneo/forge";
import React from "react";
import ResultDetails from "~app/components/Table/actions/ResultDetails";
import ResultDeviceTypeDisable from "~app/components/Table/actions/ResultDeviceTypeDisable";
import ResultDeviceTypeEnable from "~app/components/Table/actions/ResultDeviceTypeEnable";
import ResultEdit from "~app/components/Table/actions/ResultEdit";
import ResultLimitedEdit from "~app/components/Table/actions/ResultLimitedEdit";
import BuilderActionsColumn from "~app/components/Table/columns/BuilderActionsColumn";
import DeviceTypeColumn from "~app/components/Table/columns/DeviceTypeColumn";
import RedirectDeviceTypeCustomDataMappings from "~app/entities/DeviceType/actions/RedirectDeviceTypeCustomDataMappings";
import RedirectDeviceTypeHardwares from "~app/entities/DeviceType/actions/RedirectDeviceTypeHardwares";
import RedirectDeviceTypeSecrets from "~app/entities/DeviceType/actions/RedirectDeviceTypeSecrets";
import { authenticationMethod, communicationProcedure } from "~app/entities/DeviceType/enums";

const columns = {
    name: <DeviceTypeColumn {...{ path: "." }} />,
    enabled: <BooleanColumn />,
    deviceName: <TextColumn />,
    certificateCommonNamePrefix: <TextColumn />,
    communicationProcedure: <EnumColumn {...{ enum: communicationProcedure }} />,
    authenticationMethod: <EnumColumn {...{ enum: authenticationMethod }} />,
    routePrefix: <TextColumn />,
    actions: (
        <BuilderActionsColumn
            {...{
                render: ({ duplicateAction, deleteAction }) => (
                    <>
                        <ResultDetails />
                        <ResultLimitedEdit />
                        <ResultEdit denyBehavior="hide" />
                        {duplicateAction}
                        <ResultDeviceTypeDisable />
                        <ResultDeviceTypeEnable />
                        <RedirectDeviceTypeSecrets />
                        <RedirectDeviceTypeHardwares />
                        <RedirectDeviceTypeCustomDataMappings />
                        {deleteAction}
                    </>
                ),
            }}
        />
    ),
};

export default getColumns(columns);

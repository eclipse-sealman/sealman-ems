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

import { DateTimeFromFilter, DateTimeToFilter, getFields, SelectEnumFilter, TextFilter } from "@arteneo/forge";
import React from "react";
import DeviceFilter from "~app/components/Table/filters/DeviceFilter";
import MultiselectDeviceTypeFilter from "~app/components/Table/filters/MultiselectDeviceTypeFilter";
import { logLevel } from "~app/enums/LogLevel";

const filters = {
    logLevel: <SelectEnumFilter {...{ enum: logLevel }} />,
    deviceType: <MultiselectDeviceTypeFilter {...{ endpoint: "/options/device/types" }} />,
    device: <DeviceFilter {...{ endpoint: "/options/devices" }} />,
    message: <TextFilter />,
    createdAtFrom: <DateTimeFromFilter {...{ filterBy: "createdAt" }} />,
    createdAtTo: <DateTimeToFilter {...{ filterBy: "createdAt" }} />,
    id: <TextFilter hidden filterType="equal" />,
    //TODO Arek find better solution to filter by id in ShowFilters block in list
};

export default getFields(filters);
